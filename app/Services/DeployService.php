<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

/**
 * Ejecuta el despliegue local del proyecto desde GitHub y actualiza dependencias, migraciones y cachés.
 */
class DeployService
{
    /**
     * Sincroniza el código con GitHub y aplica migraciones, assets y limpieza de cachés.
     *
     * @param  array{force_migrate?: bool}  $options
     * @return array<string, mixed>
     */
    public function deploy(array $options = []): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $lockPath = storage_path('framework/deploy.lock');
        $lockHandle = @fopen($lockPath, 'c+');
        if ($lockHandle === false || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockHandle)) {
                fclose($lockHandle);
            }

            return $this->buildResult(
                ok: false,
                statusCode: 423,
                message: 'Ya hay una actualización en progreso. Intenta de nuevo en unos segundos.'
            );
        }

        try {
            return $this->executePipeline($options);
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Ejecuta la secuencia de pasos del despliegue dentro del lock exclusivo.
     *
     * @param  array{force_migrate?: bool}  $options
     * @return array<string, mixed>
     */
    protected function executePipeline(array $options = []): array
    {
        $remote = (string) config('services.deploy.remote', 'origin');
        $branch = (string) config('services.deploy.branch', 'main');
        $steps = [];

        $gitBin = $this->resolveBinary(
            config('services.deploy.git_bin'),
            [
                'C:\\Users\\ingdesarrollo\\AppData\\Local\\Programs\\Git\\cmd\\git.exe',
                'C:\\Program Files\\Git\\cmd\\git.exe',
                'C:\\Program Files (x86)\\Git\\cmd\\git.exe',
            ],
            'git'
        );

        if ($gitBin === null) {
            return $this->buildResult(
                ok: false,
                statusCode: 500,
                message: 'No se encontró el ejecutable de Git en el servidor.',
                remote: $remote,
                branch: $branch
            );
        }

        $phpBin = $this->resolvePhpBinary();

        $beforeResult = $this->runGit($gitBin, ['rev-parse', '--short', 'HEAD']);
        $beforeCommit = $beforeResult['ok'] ? trim($beforeResult['output']) : null;

        $fetchResult = $this->runGit($gitBin, ['fetch', $remote, $branch]);
        $steps[] = $this->formatStep('git fetch', $fetchResult);
        if (!$fetchResult['ok']) {
            return $this->failPipeline('Falló git fetch desde GitHub.', $remote, $branch, $beforeCommit, $beforeCommit, [], $steps);
        }

        $pullResult = $this->runGit($gitBin, ['pull', '--ff-only', $remote, $branch]);
        $steps[] = $this->formatStep('git pull', $pullResult);
        if (!$pullResult['ok']) {
            return $this->failPipeline(
                'Falló git pull (--ff-only). Verifica si hay cambios locales sin guardar en el servidor.',
                $remote,
                $branch,
                $beforeCommit,
                $beforeCommit,
                [],
                $steps
            );
        }

        $afterResult = $this->runGit($gitBin, ['rev-parse', '--short', 'HEAD']);
        $afterCommit = $afterResult['ok'] ? trim($afterResult['output']) : $beforeCommit;

        $changedFiles = $this->detectChangedFiles($gitBin, $beforeCommit, $afterCommit);

        $steps[] = $this->syncComposer($changedFiles);
        $steps[] = $this->syncFrontendAssets($changedFiles);

        $migrationStep = $this->syncMigrations($phpBin, $changedFiles, (bool) ($options['force_migrate'] ?? false));
        $steps[] = $migrationStep;
        if ($migrationStep['status'] === 'error') {
            return $this->failPipeline('Fallaron las migraciones de base de datos.', $remote, $branch, $beforeCommit, $afterCommit, $changedFiles, $steps);
        }

        $steps[] = $this->ensureStorageLink($phpBin);

        $clearResult = $this->runCommand([$phpBin, 'artisan', 'optimize:clear', '--no-interaction']);
        $steps[] = $this->formatStep('limpieza de cachés (optimize:clear)', $clearResult);
        if (!$clearResult['ok']) {
            return $this->failPipeline('Falló la limpieza de cachés de Laravel.', $remote, $branch, $beforeCommit, $afterCommit, $changedFiles, $steps);
        }

        $queueResult = $this->runCommand([$phpBin, 'artisan', 'queue:restart', '--no-interaction']);
        $steps[] = $this->formatStep('reinicio de colas (queue:restart)', $queueResult);

        $message = $beforeCommit !== null && $beforeCommit === $afterCommit
            ? 'El servidor ya estaba actualizado. Cachés limpiadas y verificaciones completadas.'
            : 'Actualización completada correctamente.';

        $result = $this->buildResult(
            ok: true,
            statusCode: 200,
            message: $message,
            remote: $remote,
            branch: $branch,
            beforeCommit: $beforeCommit,
            afterCommit: $afterCommit,
            changedFiles: $changedFiles,
            steps: $steps
        );

        Log::info('Deploy ejecutado correctamente', [
            'before' => $beforeCommit,
            'after' => $afterCommit,
            'changed_files_count' => count($changedFiles),
        ]);

        return $result;
    }

    /**
     * Obtiene la lista de archivos modificados entre dos commits.
     *
     * @return array<int, string>
     */
    protected function detectChangedFiles(string $gitBin, ?string $beforeCommit, ?string $afterCommit): array
    {
        if ($beforeCommit === null || $afterCommit === null || $beforeCommit === $afterCommit) {
            return [];
        }

        $diff = $this->runGit($gitBin, ['diff', '--name-only', $beforeCommit, $afterCommit]);
        if (!$diff['ok'] || trim($diff['output']) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($diff['output'])) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }

    /**
     * Instala dependencias de Composer si composer.lock cambió y Composer está disponible.
     *
     * @param  array<int, string>  $changedFiles
     * @return array{name: string, status: string, output: string}
     */
    protected function syncComposer(array $changedFiles): array
    {
        $composerChanged = in_array('composer.lock', $changedFiles, true) || in_array('composer.json', $changedFiles, true);
        if (!$composerChanged && is_dir(base_path('vendor'))) {
            return [
                'name' => 'dependencias PHP (composer)',
                'status' => 'skipped',
                'output' => 'Sin cambios en composer.json / composer.lock.',
            ];
        }

        $composerBin = $this->resolveBinary(
            config('services.deploy.composer_bin'),
            [
                'C:\\ProgramData\\ComposerSetup\\bin\\composer.bat',
                'C:\\ProgramData\\ComposerSetup\\bin\\composer.phar',
            ],
            'composer'
        );

        if ($composerBin === null) {
            return [
                'name' => 'dependencias PHP (composer)',
                'status' => 'warning',
                'output' => 'composer.json/lock cambió, pero Composer no está instalado en el servidor.',
            ];
        }

        $result = $this->runCommand([$composerBin, 'install', '--no-interaction', '--prefer-dist', '--optimize-autoloader'], 300);

        return $this->formatStep('dependencias PHP (composer install)', $result);
    }

    /**
     * Compila assets Vite si npm está disponible; de lo contrario informa sobre assets precompilados.
     *
     * @param  array<int, string>  $changedFiles
     * @return array{name: string, status: string, output: string}
     */
    protected function syncFrontendAssets(array $changedFiles): array
    {
        $npmBin = $this->resolveBinary(
            config('services.deploy.npm_bin'),
            [
                'C:\\Program Files\\nodejs\\npm.cmd',
                'C:\\Program Files (x86)\\nodejs\\npm.cmd',
            ],
            'npm'
        );

        if ($npmBin === null) {
            return [
                'name' => 'estilos y assets (Vite/CSS)',
                'status' => 'info',
                'output' => 'Node.js/npm no está instalado en este servidor. Los CSS en public/css/ y los compilados en public/build/ se actualizan directo desde GitHub (recuerda correr "npm run build" en tu PC antes de subir cambios de Tailwind/Vite).',
            ];
        }

        $frontendChanged = $this->hasFrontendChanges($changedFiles);
        if (!$frontendChanged && is_file(public_path('build/manifest.json'))) {
            return [
                'name' => 'estilos y assets (npm run build)',
                'status' => 'skipped',
                'output' => 'Sin cambios en archivos frontend.',
            ];
        }

        if (!is_dir(base_path('node_modules')) || in_array('package-lock.json', $changedFiles, true)) {
            $installCmd = is_file(base_path('package-lock.json')) ? [$npmBin, 'ci'] : [$npmBin, 'install'];
            $installResult = $this->runCommand($installCmd, 300);
            if (!$installResult['ok']) {
                return $this->formatStep('estilos y assets (npm install)', $installResult);
            }
        }

        $buildResult = $this->runCommand([$npmBin, 'run', 'build'], 300);

        return $this->formatStep('estilos y assets (npm run build)', $buildResult);
    }

    /**
     * Determina si hubo cambios en fuentes de frontend o vistas.
     *
     * @param  array<int, string>  $changedFiles
     */
    protected function hasFrontendChanges(array $changedFiles): bool
    {
        foreach ($changedFiles as $file) {
            if (
                in_array($file, ['package.json', 'package-lock.json', 'vite.config.js', 'tailwind.config.js'], true)
                || str_starts_with($file, 'resources/css/')
                || str_starts_with($file, 'resources/js/')
                || str_starts_with($file, 'resources/views/')
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ejecuta migraciones pendientes en cada despliegue para garantizar que el esquema
     * de base de datos esté al día en producción.
     *
     * Antes de ejecutar migrate, registra directamente en la tabla `migrations` las
     * migraciones antiguas que ya están aplicadas físicamente en la base de datos
     * pero no aparecen registradas (por ejemplo, tablas creadas manualmente).
     * Después ejecuta migrate y deja visible el estado final de las migraciones.
     *
     * @param  array<int, string>  $changedFiles
     * @return array{name: string, status: string, output: string}
     */
    protected function syncMigrations(string $phpBin, array $changedFiles, bool $forceMigrate): array
    {
        // Migraciones antiguas que ya existen físicamente en producción pero que
        // pueden no estar registradas en la tabla `migrations`.
        // Formato: nombre de la migración => tabla que debe existir.
        $legacyMigrations = [
            '2026_05_12_221050_create_estado_gestacions_table' => 'estados_gestacion',
        ];

        $markedAsExecuted = [];

        try {
            if (Schema::hasTable('migrations')) {
                foreach ($legacyMigrations as $migrationName => $tableName) {
                    if (! Schema::hasTable($tableName)) {
                        continue;
                    }

                    if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                        continue;
                    }

                    $nextBatch = ((int) DB::table('migrations')->max('batch')) + 1;

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => $nextBatch,
                    ]);

                    $markedAsExecuted[] = $migrationName;
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('No se pudieron sincronizar las migraciones legacy antes del deploy', [
                'error' => $exception->getMessage(),
            ]);
        }

        // Ejecutar migrate para aplicar solo las migraciones realmente pendientes.
        $result = $this->runCommand([$phpBin, 'artisan', 'migrate', '--force', '--no-interaction']);

        // Consultar el estado final de las migraciones para dejarlo visible en el deploy.
        $statusResult = $this->runCommand([$phpBin, 'artisan', 'migrate:status', '--no-interaction']);

        $output = $result['output'];

        if ($markedAsExecuted !== []) {
            $output = 'Migraciones marcadas como ejecutadas (la tabla ya existía): '
                . implode(', ', $markedAsExecuted)
                . "\n\n" . $output;
        }

        if ($statusResult['ok']) {
            $output .= "\n\nEstado de las migraciones:\n" . $statusResult['output'];
        }

        return [
            'name' => 'migraciones (php artisan migrate)',
            'status' => $result['ok'] ? 'ok' : 'error',
            'output' => $output,
        ];
    }

    /**
     * Crea el enlace simbólico public/storage si aún no existe.
     *
     * @return array{name: string, status: string, output: string}
     */
    protected function ensureStorageLink(string $phpBin): array
    {
        if (file_exists(public_path('storage'))) {
            return [
                'name' => 'enlace simbólico (storage:link)',
                'status' => 'skipped',
                'output' => 'El enlace public/storage ya existe.',
            ];
        }

        $result = $this->runCommand([$phpBin, 'artisan', 'storage:link', '--no-interaction']);

        return $this->formatStep('enlace simbólico (storage:link)', $result);
    }

    /**
     * Ejecuta un comando de Git agregando safe.directory para evitar bloqueos por usuario de servicio.
     *
     * @param  array<int, string>  $args
     * @return array{ok: bool, output: string, exit_code: int}
     */
    protected function runGit(string $gitBin, array $args): array
    {
        $safeDir = str_replace('\\', '/', base_path());

        return $this->runCommand(array_merge([$gitBin, '-c', 'safe.directory=' . $safeDir], $args));
    }

    /**
     * Ejecuta un proceso en la raíz del proyecto y devuelve su salida combinada.
     *
     * @param  array<int, string>  $command
     * @return array{ok: bool, output: string, exit_code: int}
     */
    protected function runCommand(array $command, int $timeout = 180): array
    {
        $process = new Process($command, base_path(), null, null, $timeout);
        $process->run();

        $output = trim($process->getOutput() . "\n" . $process->getErrorOutput());

        return [
            'ok' => $process->isSuccessful(),
            'output' => $output !== '' ? $output : '(sin salida)',
            'exit_code' => $process->getExitCode() ?? 1,
        ];
    }

    /**
     * Resuelve el ejecutable CLI de PHP (evita devolver httpd.exe bajo mod_php).
     */
    protected function resolvePhpBinary(): string
    {
        $configured = config('services.deploy.php_bin');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        if (defined('PHP_BINARY') && strtolower(basename(PHP_BINARY)) === 'php.exe' && is_file(PHP_BINARY)) {
            return PHP_BINARY;
        }

        return $this->resolveBinary(null, ['C:\\xampp\\php\\php.exe'], 'php') ?? 'php';
    }

    /**
     * Busca un binario primero en configuración, luego en rutas conocidas y por último en PATH.
     *
     * @param  array<int, string>  $candidates
     */
    protected function resolveBinary(mixed $configured, array $candidates, string $fallbackName): ?string
    {
        if (is_string($configured) && trim($configured) !== '') {
            $trimmed = trim($configured);
            if (is_file($trimmed)) {
                return $trimmed;
            }
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $locator = DIRECTORY_SEPARATOR === '\\' ? ['where.exe', $fallbackName] : ['which', $fallbackName];
        $probe = new Process($locator, base_path(), null, null, 10);
        $probe->run();
        if ($probe->isSuccessful()) {
            $firstLine = strtok(trim($probe->getOutput()), "\r\n");
            if (is_string($firstLine) && $firstLine !== '' && is_file($firstLine)) {
                return $firstLine;
            }
        }

        return null;
    }

    /**
     * Formatea el resultado de un paso para la respuesta del despliegue.
     *
     * @param  array{ok: bool, output: string, exit_code: int}  $result
     * @return array{name: string, status: string, output: string}
     */
    protected function formatStep(string $name, array $result): array
    {
        return [
            'name' => $name,
            'status' => $result['ok'] ? 'ok' : 'error',
            'output' => $result['output'],
        ];
    }

    /**
     * Registra el error del despliegue y construye la respuesta fallida.
     *
     * @param  array<int, string>  $changedFiles
     * @param  array<int, array{name: string, status: string, output: string}>  $steps
     * @return array<string, mixed>
     */
    protected function failPipeline(
        string $message,
        string $remote,
        string $branch,
        ?string $beforeCommit,
        ?string $afterCommit,
        array $changedFiles,
        array $steps
    ): array {
        Log::error('Error en deploy', [
            'message' => $message,
            'steps' => $steps,
        ]);

        return $this->buildResult(
            ok: false,
            statusCode: 500,
            message: $message,
            remote: $remote,
            branch: $branch,
            beforeCommit: $beforeCommit,
            afterCommit: $afterCommit,
            changedFiles: $changedFiles,
            steps: $steps
        );
    }

    /**
     * Construye la estructura uniforme de respuesta del despliegue.
     *
     * @param  array<int, string>  $changedFiles
     * @param  array<int, array{name: string, status: string, output: string}>  $steps
     * @return array<string, mixed>
     */
    protected function buildResult(
        bool $ok,
        int $statusCode,
        string $message,
        string $remote = 'origin',
        string $branch = 'main',
        ?string $beforeCommit = null,
        ?string $afterCommit = null,
        array $changedFiles = [],
        array $steps = []
    ): array {
        return [
            'ok' => $ok,
            'status_code' => $statusCode,
            'message' => $message,
            'remote' => $remote,
            'branch' => $branch,
            'before_commit' => $beforeCommit,
            'after_commit' => $afterCommit,
            'changed_files' => $changedFiles,
            'steps' => $steps,
            'executed_at' => now()->format('Y-m-d H:i:s'),
        ];
    }
}
