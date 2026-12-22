<?php

namespace App\Services;

use App\Models\DocumentoDisciplinario;
use App\Models\FaltaDisciplinaria;
use App\Models\User;
use App\Support\DisciplinaryWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Throwable;
use UnexpectedValueException;

class DisciplinaryDocumentService
{
    private const DOCUMENT_COLUMNS = [
        'falta_disciplinaria_id',
        'usuario_id',
        'tipo',
        'version',
        'estado',
        'ruta',
        'nombre_original',
        'vigente',
        'fecha_generacion',
        'metadata',
    ];

    public function __construct(private readonly Filesystem $files)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(
        FaltaDisciplinaria $process,
        string $type,
        string $view,
        array $data = [],
        ?int $version = null
    ): DomPdfDocument {
        $typeDefinition = $this->typeDefinition($type);
        $configuration = $this->documentConfiguration();

        return Pdf::loadView(
            $view,
            array_merge(
                [
                    'proceso' => $process,
                    'falta' => $process,
                    'documento_tipo' => $type,
                    'documento_titulo' => $typeDefinition['label'],
                    'documento_version' => $version,
                    'documento_codigo' => $process->codigo,
                    'documento_layout' => $configuration['layout'],
                    'documento_header' => $configuration['header'],
                    'documento_footer' => $configuration['footer'],
                ],
                $data
            )
        )->setPaper(
            $configuration['paper'],
            $configuration['orientation']
        );
    }

    public function renderCitationCopy(
        DocumentoDisciplinario $document,
        ?string $signaturePath
    ): string {
        $process = FaltaDisciplinaria::query()->findOrFail(
            $document->falta_disciplinaria_id
        );
        $view = data_get(
            $document->metadata,
            'view',
            'faltas_disciplinarias.pdf.citation'
        );

        $pdf = $this->render(
            $process,
            'citation',
            is_string($view) ? $view : 'faltas_disciplinarias.pdf.citation',
            ['citationSignaturePath' => $signaturePath],
            (int) $document->version
        );
        $contents = $pdf->output();

        return $this->appendCitationPdfAttachments($process, $contents);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $metadata
     */
    public function generate(
        FaltaDisciplinaria $process,
        User $actor,
        string $type,
        string $view,
        array $data = [],
        array $metadata = []
    ): DocumentoDisciplinario {
        $this->ensureEnabledAndReady($actor);
        $typeDefinition = $this->typeDefinition($type);
        $configuration = $this->documentConfiguration();
        $generatedPath = null;

        try {
            return DB::transaction(function () use (
                $process,
                $actor,
                $type,
                $typeDefinition,
                $view,
                $data,
                $metadata,
                $configuration,
                &$generatedPath
            ): DocumentoDisciplinario {
                $lockedProcess = FaltaDisciplinaria::query()
                    ->lockForUpdate()
                    ->findOrFail($process->getKey());

                $lastVersion = DocumentoDisciplinario::query()
                    ->where('falta_disciplinaria_id', $lockedProcess->getKey())
                    ->where('tipo', $type)
                    ->lockForUpdate()
                    ->max('version');
                $version = ((int) $lastVersion) + 1;

                $pdf = $this->render($lockedProcess, $type, $view, $data, $version);
                $relativePath = $this->nextRelativePath(
                    $lockedProcess,
                    $typeDefinition,
                    $version,
                    $configuration
                );
                $absolutePath = storage_path($relativePath);
                $this->files->ensureDirectoryExists(dirname($absolutePath));

                $generatedPath = $absolutePath;

                $pdfContent = $pdf->output();

                if ($type === 'citation') {
                    $pdfContent = $this->appendCitationPdfAttachments(
                        $lockedProcess,
                        $pdfContent
                    );
                }

                if ($this->files->put($absolutePath, $pdfContent) === false) {
                    throw new RuntimeException('No fue posible guardar el documento disciplinario.');
                }

                DocumentoDisciplinario::query()
                    ->where('falta_disciplinaria_id', $lockedProcess->getKey())
                    ->where('tipo', $type)
                    ->where('vigente', true)
                    ->update(['vigente' => false]);

                return DocumentoDisciplinario::create([
                    'falta_disciplinaria_id' => $lockedProcess->getKey(),
                    'usuario_id' => $actor->getKey(),
                    'tipo' => $type,
                    'version' => $version,
                    'estado' => $configuration['generated_state'],
                    'ruta' => str_replace('\\', '/', $relativePath),
                    'nombre_original' => basename($relativePath),
                    'vigente' => true,
                    'fecha_generacion' => now(),
                    'metadata' => array_merge(
                        [
                            'view' => $view,
                            'workflow_version' => DisciplinaryWorkflow::version(),
                        ],
                        $metadata
                    ),
                ]);
            });
        } catch (Throwable $exception) {
            if ($generatedPath !== null && $this->files->exists($generatedPath)) {
                $this->files->delete($generatedPath);
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $metadata
     */
    public function replace(
        FaltaDisciplinaria $process,
        User $actor,
        DocumentoDisciplinario $document,
        string $view,
        array $data = [],
        array $metadata = []
    ): DocumentoDisciplinario {
        $this->ensureEnabledAndReady($actor);
        $configuration = $this->documentConfiguration();

        return DB::transaction(function () use (
            $process,
            $document,
            $view,
            $data,
            $metadata,
            $configuration
        ): DocumentoDisciplinario {
            $lockedProcess = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());
            $lockedDocument = DocumentoDisciplinario::query()
                ->lockForUpdate()
                ->findOrFail($document->getKey());

            if (
                (int) $lockedDocument->falta_disciplinaria_id !== (int) $lockedProcess->getKey()
            ) {
                throw new RuntimeException('El documento seleccionado no corresponde al proceso disciplinario.');
            }

            $pdf = $this->render(
                $lockedProcess,
                $lockedDocument->tipo,
                $view,
                $data,
                (int) $lockedDocument->version
            );
            $absolutePath = storage_path($lockedDocument->ruta);
            $storageRoot = realpath(storage_path(
                trim((string) $configuration['storage_directory'], '/\\')
            ));
            $absolutePathNormalized = str_replace('/', DIRECTORY_SEPARATOR, $absolutePath);

            if (
                $storageRoot === false
                || !Str::startsWith(
                    dirname($absolutePathNormalized),
                    $storageRoot . DIRECTORY_SEPARATOR
                )
            ) {
                throw new RuntimeException('La ruta del documento no pertenece al almacenamiento disciplinario.');
            }

            $this->files->ensureDirectoryExists(dirname($absolutePath));
            $pdfContent = $pdf->output();

            if ($lockedDocument->tipo === 'citation') {
                $pdfContent = $this->appendCitationPdfAttachments(
                    $lockedProcess,
                    $pdfContent
                );
            }

            $this->files->replace($absolutePath, $pdfContent);

            $lockedDocument->estado = (string) $configuration['generated_state'];
            $lockedDocument->vigente = true;
            $lockedDocument->fecha_generacion = now();
            $lockedDocument->metadata = array_merge(
                $lockedDocument->metadata ?? [],
                [
                    'view' => $view,
                    'workflow_version' => DisciplinaryWorkflow::version(),
                    'updated_in_place' => true,
                ],
                $metadata
            );
            $lockedDocument->save();

            return $lockedDocument->refresh();
        });
    }

    /**
     * @return array<string, string>
     */
    private function typeDefinition(string $type): array
    {
        $definition = DisciplinaryWorkflow::documentType($type);

        foreach (['label', 'filename'] as $key) {
            if (!isset($definition[$key]) || !is_string($definition[$key]) || $definition[$key] === '') {
                throw new UnexpectedValueException("La propiedad {$key} del documento {$type} no es válida.");
            }
        }

        return $definition;
    }

    /**
     * @return array<string, string>
     */
    private function documentConfiguration(): array
    {
        $configuration = DisciplinaryWorkflow::documentConfiguration();
        $required = [
            'layout',
            'header',
            'footer',
            'paper',
            'orientation',
            'storage_directory',
            'generated_state',
        ];

        foreach ($required as $key) {
            if (!isset($configuration[$key]) || !is_string($configuration[$key]) || $configuration[$key] === '') {
                throw new UnexpectedValueException("La configuración documental {$key} no es válida.");
            }
        }

        return $configuration;
    }

    /**
     * @param array<string, string> $type
     * @param array<string, mixed> $configuration
     */
    private function nextRelativePath(
        FaltaDisciplinaria $process,
        array $type,
        int $version,
        array $configuration
    ): string {
        $baseDirectory = trim(
            $configuration['storage_directory'],
            '/\\'
        );
        $filenameBase = Str::slug($type['filename']);
        $filename = sprintf(
            '%s-v%02d-%s.pdf',
            $filenameBase,
            $version,
            now()->format('YmdHis')
        );

        return implode('/', [
            $baseDirectory,
            (string) $process->getKey(),
            $filename,
        ]);
    }

    private function ensureEnabledAndReady(User $actor): void
    {
        if (!DisciplinaryWorkflow::enabled()) {
            throw new LogicException('La generación de documentos del flujo nuevo no está habilitada.');
        }

        if (!DisciplinaryWorkflow::roleCan((int) $actor->role_id, 'manage')) {
            throw new AuthorizationException('No tienes permiso para generar documentos disciplinarios.');
        }

        if (
            !Schema::hasTable('documentos_disciplinarios')
            || !Schema::hasColumns('documentos_disciplinarios', self::DOCUMENT_COLUMNS)
            || !Schema::hasTable('faltas_disciplinarias')
        ) {
            throw new RuntimeException('Las migraciones de documentos disciplinarios no están aplicadas.');
        }
    }

    private function appendCitationPdfAttachments(
        FaltaDisciplinaria $process,
        string $basePdf
    ): string {
        $attachments = data_get(
            $process->formulacion_cargos,
            'anexos',
            []
        );

        if (!is_array($attachments)) {
            return $basePdf;
        }

        $disk = Storage::disk('local');
        $root = realpath($disk->path(
            'anexos_disciplinarios/' . $process->getKey()
        ));
        $pdfPaths = [];

        foreach ($attachments as $attachment) {
            $relativePath = (string) ($attachment['ruta'] ?? '');
            $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
            $mime = strtolower((string) ($attachment['mime'] ?? ''));

            if ($extension !== 'pdf' && $mime !== 'application/pdf') {
                continue;
            }

            $path = realpath($disk->path($relativePath));

            if (
                $root === false
                || $path === false
                || !Str::startsWith($path, $root . DIRECTORY_SEPARATOR)
            ) {
                throw new RuntimeException('Uno de los anexos PDF no está disponible dentro del expediente.');
            }

            $pdfPaths[] = $path;
        }

        if ($pdfPaths === []) {
            return $basePdf;
        }

        $temporaryBase = tempnam(sys_get_temp_dir(), 'disc-citation-');

        if ($temporaryBase === false) {
            throw new RuntimeException('No fue posible preparar la citación para anexar documentos PDF.');
        }

        try {
            if (file_put_contents($temporaryBase, $basePdf) === false) {
                throw new RuntimeException('No fue posible preparar el PDF base de la citación.');
            }

            $mergedPdf = new Fpdi();

            foreach ([$temporaryBase, ...$pdfPaths] as $source) {
                try {
                    $pageCount = $mergedPdf->setSourceFile($source);
                } catch (Throwable $exception) {
                    throw new RuntimeException(
                        'No fue posible anexar uno de los PDF. Verifica que no esté protegido o dañado.',
                        0,
                        $exception
                    );
                }

                for ($page = 1; $page <= $pageCount; $page++) {
                    $template = $mergedPdf->importPage($page);
                    $size = $mergedPdf->getTemplateSize($template);
                    $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                    $mergedPdf->AddPage($orientation, [
                        $size['width'],
                        $size['height'],
                    ]);
                    $mergedPdf->useTemplate(
                        $template,
                        0,
                        0,
                        $size['width'],
                        $size['height']
                    );
                }
            }

            return $mergedPdf->Output('S');
        } finally {
            $this->files->delete($temporaryBase);
        }
    }
}
