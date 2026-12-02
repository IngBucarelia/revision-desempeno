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
            ->view('deploy.result', ['result' => $result], $statusCode);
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
