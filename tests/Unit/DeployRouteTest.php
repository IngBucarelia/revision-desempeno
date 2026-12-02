<?php

use App\Services\DeployService;
use Mockery\MockInterface;

uses(Tests\TestCase::class);

it('rechaza peticiones sin token con estado 403', function () {
    config()->set('services.deploy.token', 'secret-test-token');

    $this->get('/deploy')->assertStatus(403);
    $this->postJson('/deploy')->assertStatus(403);
});

it('rechaza un token incorrecto con estado 403', function () {
    config()->set('services.deploy.token', 'secret-test-token');

    $this->get('/deploy?token=wrong-token')->assertStatus(403);
    $this->withHeader('X-Deploy-Token', 'wrong-token')
        ->postJson('/deploy')
        ->assertStatus(403);
});

it('devuelve 503 cuando DEPLOY_TOKEN no está configurado', function () {
    config()->set('services.deploy.token', '');

    $this->get('/deploy?token=anything')->assertStatus(503);
});

it('acepta token por query string en GET y renderiza la vista HTML', function () {
    config()->set('services.deploy.token', 'secret-test-token');

    $this->mock(DeployService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('deploy')
            ->once()
            ->with(['force_migrate' => false])
            ->andReturn([
                'ok' => true,
                'status_code' => 200,
                'message' => 'Actualización completada correctamente.',
                'remote' => 'origin',
                'branch' => 'main',
                'before_commit' => '1111111',
                'after_commit' => '2222222',
                'changed_files' => ['public/css/estilos.css'],
                'steps' => [
                    ['name' => 'git pull', 'status' => 'ok', 'output' => 'Updating 1111111..2222222'],
                ],
                'executed_at' => '2026-12-02 15:00:00',
            ]);
    });

    $response = $this->get('/deploy?token=secret-test-token');

    $response->assertStatus(200)
        ->assertSee('Actualización del Servidor')
        ->assertSee('public/css/estilos.css');
});

it('acepta token por cabecera X-Deploy-Token en POST sin CSRF y devuelve JSON', function () {
    config()->set('services.deploy.token', 'secret-test-token');

    $this->mock(DeployService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('deploy')
            ->once()
            ->with(['force_migrate' => true])
            ->andReturn([
                'ok' => true,
                'status_code' => 200,
                'message' => 'Actualización completada correctamente.',
                'remote' => 'origin',
                'branch' => 'main',
                'before_commit' => '1111111',
                'after_commit' => '1111111',
                'changed_files' => [],
                'steps' => [],
                'executed_at' => '2026-12-02 15:00:00',
            ]);
    });

    $response = $this->withHeader('X-Deploy-Token', 'secret-test-token')
        ->post('/deploy?migrate=1');

    $response->assertStatus(200)
        ->assertJsonPath('ok', true);
});

it('acepta firma HMAC de GitHub en POST', function () {
    $secret = 'secret-test-token';
    config()->set('services.deploy.token', $secret);

    $this->mock(DeployService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('deploy')
            ->once()
            ->andReturn([
                'ok' => true,
                'status_code' => 200,
                'message' => 'Actualización completada correctamente.',
                'remote' => 'origin',
                'branch' => 'main',
                'before_commit' => '1111111',
                'after_commit' => '1111111',
                'changed_files' => [],
                'steps' => [],
                'executed_at' => '2026-12-02 15:00:00',
            ]);
    });

    $payload = json_encode(['ref' => 'refs/heads/main'], JSON_THROW_ON_ERROR);
    $signature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

    $response = $this->call(
        'POST',
        '/deploy',
        [],
        [],
        [],
        [
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ],
        $payload
    );

    $response->assertStatus(200)
        ->assertJsonPath('ok', true);
});
