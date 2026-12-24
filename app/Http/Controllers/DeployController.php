<?php

namespace App\Http\Controllers;

use App\Services\DeployService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Expone un endpoint protegido por token para actualizar el servidor desde GitHub.
 */
class DeployController extends Controller
{
    public function __construct(private readonly DeployService $deployService)
    {
    }

    /**
     * Valida el token de despliegue y ejecuta la actualización del proyecto.
     */
    public function handle(Request $request): JsonResponse|Response
    {
        $expectedToken = (string) config('services.deploy.token');
        if ($expectedToken === '') {
            return $this->unauthorizedResponse($request, 503, 'DEPLOY_TOKEN no está configurado en el servidor.');
        }

        if (!$this->isAuthorized($request, $expectedToken)) {
            return $this->unauthorizedResponse($request, 403, 'Token de despliegue inválido o ausente.');
        }

        $result = $this->deployService->deploy([
            'force_migrate' => $request->boolean('migrate'),
        ]);
        $statusCode = (int) ($result['status_code'] ?? 200);

        if ($request->expectsJson() || $request->isMethod('post')) {
            return response()->json($result, $statusCode);
        }

        return response()
            ->view('deploy.result', [
                'result' => $result,
                'laravelLog' => $this->latestLaravelLog(),
            ], $statusCode);
    }

    /**
     * @return array{available: bool, filename: string|null, modified_at: string|null, latest_entry_at: string|null, lines: array<int, string>}
     */
    private function latestLaravelLog(int $limit = 50): array
    {
        $logFiles = array_filter(
            glob(storage_path('logs/laravel*.log')) ?: [],
            static fn (string $path): bool => is_file($path) && is_readable($path)
        );

        if ($logFiles === []) {
            return [
                'available' => false,
                'filename' => null,
                'modified_at' => null,
                'latest_entry_at' => null,
                'lines' => [],
            ];
        }

        usort(
            $logFiles,
            static fn (string $a, string $b): int => (filemtime($b) <=> filemtime($a))
                ?: strcmp($b, $a)
        );

        $logFile = $logFiles[0];
        $lines = $this->tailFileLines($logFile, $limit);
        $latestEntryAt = null;

        foreach (array_reverse($lines) as $line) {
            if (preg_match('/^\[([0-9]{4}-[0-9]{2}-[0-9]{2}[^\]]*)\]/', $line, $matches)) {
                $latestEntryAt = $matches[1];
                break;
            }
        }

        return [
            'available' => true,
            'filename' => basename($logFile),
            'modified_at' => date('d/m/Y H:i:s', (int) filemtime($logFile)),
            'latest_entry_at' => $latestEntryAt,
            'lines' => $lines,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function tailFileLines(string $path, int $limit): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return [];
        }

        try {
            fseek($handle, 0, SEEK_END);
            $position = (int) ftell($handle);
            $buffer = '';

            while ($position > 0 && substr_count($buffer, "\n") <= $limit) {
                $readSize = min(8192, $position);
                $position -= $readSize;
                fseek($handle, $position);
                $chunk = fread($handle, $readSize);

                if ($chunk === false) {
                    break;
                }

                $buffer = $chunk . $buffer;
            }

            if ($position > 0) {
                $firstNewLine = strpos($buffer, "\n");

                if ($firstNewLine !== false) {
                    $buffer = substr($buffer, $firstNewLine + 1);
                }
            }

            $lines = preg_split('/\r\n|\n|\r/', $buffer) ?: [];

            if ($lines !== [] && end($lines) === '') {
                array_pop($lines);
            }

            return array_slice($lines, -$limit);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Verifica el token por query/body, cabecera personalizada, Bearer o firma HMAC de GitHub.
     */
    protected function isAuthorized(Request $request, string $expectedToken): bool
    {
        $candidates = [
            $request->header('X-Deploy-Token'),
            $request->bearerToken(),
            $request->input('token'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && hash_equals($expectedToken, $candidate)) {
                return true;
            }
        }

        $githubSignature = $request->header('X-Hub-Signature-256');
        if (is_string($githubSignature) && str_starts_with($githubSignature, 'sha256=')) {
            $computed = 'sha256=' . hash_hmac('sha256', $request->getContent(), $expectedToken);
            if (hash_equals($computed, $githubSignature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Devuelve respuesta uniforme de error de autenticación según el tipo de cliente.
     */
    protected function unauthorizedResponse(Request $request, int $statusCode, string $message): JsonResponse|Response
    {
        if ($request->expectsJson() || $request->isMethod('post')) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $statusCode);
        }

        return response($message, $statusCode, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
