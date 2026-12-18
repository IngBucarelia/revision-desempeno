# Especificación para replicar el despliegue automático Laravel

## Instrucción para la IA que use este archivo

Implementa en el proyecto destino un endpoint protegido que actualice el código desde un repositorio Git, ejecute las tareas posteriores al despliegue y devuelva un reporte HTML o JSON.

No copies literalmente valores específicos de este proyecto. En particular, adapta:

- nombre del proyecto;
- proveedor de Git y URL del repositorio;
- rama de despliegue;
- token secreto;
- rutas absolutas de PHP, Git, Composer y npm;
- sistema operativo del servidor;
- migraciones legacy;
- comandos de compilación de frontend;
- permisos del usuario que ejecuta el servidor web;
- estrategia de colas, cachés y almacenamiento.

La referencia descrita aquí corresponde a una aplicación Laravel 12 ejecutándose con un usuario de servidor con acceso al repositorio Git y a los binarios de línea de comandos.

## Objetivo

Exponer `GET|POST /deploy` para ejecutar, sin autenticación de usuario y sin CSRF, un despliegue protegido por secreto.

El endpoint debe:

1. Autorizar la petición mediante token o firma HMAC.
2. Impedir despliegues simultáneos.
3. Obtener los cambios del repositorio remoto.
4. Actualizar únicamente con un pull fast-forward.
5. Detectar los archivos modificados entre el commit anterior y el nuevo.
6. Sincronizar dependencias PHP cuando sea necesario.
7. Sincronizar o compilar assets frontend cuando sea necesario.
8. Ejecutar migraciones.
9. Crear el enlace de almacenamiento público cuando falte.
10. Limpiar cachés de Laravel.
11. Reiniciar los workers de cola cuando existan.
12. Mostrar o devolver un resultado detallado de cada paso.

No se ejecutan tests dentro del despliegue.

## Arquitectura esperada

Crear o adaptar estos archivos:

```text
app/
├── Http/
│   └── Controllers/
│       └── DeployController.php
└── Services/
    └── DeployService.php

bootstrap/
└── app.php

config/
└── services.php

resources/
└── views/
    └── deploy/
        └── result.blade.php

routes/
└── web.php

tests/
└── Unit/
    └── DeployRouteTest.php
```

También agregar variables a `.env` y `.env.example`.

## Responsabilidad de cada componente

### `DeployController`

Responsabilidades:

- leer el token esperado desde `config('services.deploy.token')`;
- responder `503` si el token no está configurado;
- validar cualquiera de estos mecanismos:
  - cabecera `X-Deploy-Token`;
  - Bearer token;
  - campo `token` del query string o body;
  - firma `X-Hub-Signature-256` usada por GitHub;
- comparar secretos con `hash_equals`;
- pasar `migrate` al servicio como booleano `force_migrate`;
- devolver:
  - JSON cuando la petición es `POST`;
  - JSON cuando la petición espera JSON;
  - la vista `deploy.result` para un `GET` normal;
  - texto plano para errores de autorización en un `GET` normal.

No debe ejecutar comandos directamente. Esa responsabilidad pertenece a `DeployService`.

### `DeployService`

Responsabilidades:

- resolver ejecutables de Git, PHP, Composer y npm;
- ejecutar procesos con `Symfony\Component\Process\Process`;
- usar `base_path()` como directorio de trabajo;
- manejar el lock exclusivo;
- ejecutar el pipeline;
- formatear los pasos;
- registrar éxito y error;
- generar siempre la misma estructura de resultado.

No debe construir comandos concatenados como una sola cadena. Cada comando debe ser un arreglo de argumentos para reducir riesgos de inyección.

### `deploy.result`

Vista HTML sin dependencia del layout autenticado porque `/deploy` es un endpoint público protegido por token.

Debe mostrar:

- estado general: completado o error;
- mensaje;
- remoto y rama;
- commit anterior;
- commit actual;
- fecha y hora;
- archivos modificados;
- cada paso con nombre, estado y salida.

Estados visuales esperados:

- `ok`;
- `error`;
- `warning`;
- `info`;
- `skipped`.

### Ruta

Registrar la ruta fuera de cualquier middleware que exija sesión de usuario:

```php
use App\Http\Controllers\DeployController;

Route::match(['get', 'post'], '/deploy', [DeployController::class, 'handle'])
    ->name('deploy.handle');
```

La ruta no debe moverse a un grupo `auth` porque GitHub y clientes CLI deben poder invocarla sin login.

### Excepción CSRF

Laravel 12 usa `bootstrap/app.php`. Para aceptar un webhook `POST`, excluir `/deploy` de CSRF:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->validateCsrfTokens(except: [
        'deploy',
        'deploy/*',
    ]);
})
```

En versiones antiguas de Laravel, adaptar esta regla a `app/Http/Middleware/VerifyCsrfToken.php` o al mecanismo equivalente.

## Configuración

Agregar en `config/services.php`:

```php
'deploy' => [
    'token' => env('DEPLOY_TOKEN'),
    'remote' => env('DEPLOY_REMOTE', 'origin'),
    'branch' => env('DEPLOY_BRANCH', 'main'),
    'git_bin' => env('DEPLOY_GIT_BIN'),
    'php_bin' => env('DEPLOY_PHP_BIN'),
    'composer_bin' => env('DEPLOY_COMPOSER_BIN'),
    'npm_bin' => env('DEPLOY_NPM_BIN'),
],
```

Agregar al menos estas variables en `.env.example`:

```dotenv
DEPLOY_TOKEN=
DEPLOY_REMOTE=origin
DEPLOY_BRANCH=main
```

En el `.env` del servidor configurar un secreto real. Se recomienda agregar también los binarios cuando el servidor no los encuentra en `PATH`:

```dotenv
DEPLOY_GIT_BIN=
DEPLOY_PHP_BIN=
DEPLOY_COMPOSER_BIN=
DEPLOY_NPM_BIN=
```

Ejemplos Windows:

```dotenv
DEPLOY_GIT_BIN="C:\Program Files\Git\cmd\git.exe"
DEPLOY_PHP_BIN="C:\xampp\php\php.exe"
DEPLOY_COMPOSER_BIN="C:\ProgramData\ComposerSetup\bin\composer.bat"
DEPLOY_NPM_BIN="C:\Program Files\nodejs\npm.cmd"
```

Ejemplos Linux:

```dotenv
DEPLOY_GIT_BIN=/usr/bin/git
DEPLOY_PHP_BIN=/usr/bin/php
DEPLOY_COMPOSER_BIN=/usr/local/bin/composer
DEPLOY_NPM_BIN=/usr/bin/npm
```

Nunca copiar un valor real de `DEPLOY_TOKEN` a este archivo ni al repositorio.

Después de cambiar `.env` en producción, borrar o reconstruir la caché de configuración:

```bash
php artisan optimize:clear
```

## Contrato de autorización

### Métodos aceptados

Orden de validación:

1. `X-Deploy-Token: <secreto>`
2. `Authorization: Bearer <secreto>`
3. `token=<secreto>` en query string o body
4. `X-Hub-Signature-256: sha256=<hmac>`

Para la firma HMAC:

```text
firma = "sha256=" + HMAC-SHA256(contenido_raw_de_la_peticion, DEPLOY_TOKEN)
```

La firma debe calcularse con el cuerpo sin modificarlo.

### Respuestas de autorización

| Situación | Estado | Respuesta |
| --- | ---: | --- |
| Token no configurado | `503` | JSON en POST/JSON; texto plano en GET normal |
| Token inválido o ausente | `403` | JSON en POST/JSON; texto plano en GET normal |
| Autorizado | `200/423/500` | Resultado de despliegue |

Para producción, preferir cabecera o firma HMAC. Evitar enviar el token por query string porque puede quedar registrado en historial, proxies o logs.

## Contrato de respuesta

El servicio debe devolver:

```json
{
  "ok": true,
  "status_code": 200,
  "message": "Actualización completada correctamente.",
  "remote": "origin",
  "branch": "main",
  "before_commit": "1111111",
  "after_commit": "2222222",
  "changed_files": [
    "resources/views/ejemplo.blade.php"
  ],
  "steps": [
    {
      "name": "git pull",
      "status": "ok",
      "output": "Updating 1111111..2222222"
    }
  ],
  "executed_at": "2026-12-16 12:00:00"
}
```

La vista Blade recibe esta estructura completa como `$result`.

### Estados HTTP del pipeline

| Situación | Estado |
| --- | ---: |
| Deploy completado | `200` |
| Otro deploy está en curso | `423` |
| Token faltante o inválido | `403` |
| Token no configurado | `503` |
| Fallo crítico del pipeline | `500` |

## Pipeline obligatorio

### 1. Lock exclusivo

Crear o abrir:

```text
storage/framework/deploy.lock
```

Adquirir un lock no bloqueante con `flock`.

- Si no se obtiene: devolver `423`.
- Si se obtiene: liberar siempre el lock en `finally`.

Esto evita dos peticiones concurrentes ejecutando Git, migraciones o builds al mismo tiempo.

### 2. Resolución de binarios

Resolver cada ejecutable en este orden:

1. valor configurado en `services.deploy`;
2. rutas conocidas para el sistema operativo;
3. `PATH` mediante `where.exe` en Windows o `which` en Linux/macOS.

PHP requiere una regla especial:

- no aceptar `httpd.exe` como CLI;
- usar `PHP_BINARY` solo si termina en `php` o `php.exe`;
- permitir `DEPLOY_PHP_BIN`;
- usar una ruta CLI conocida como respaldo.

Esta regla es necesaria cuando Laravel se ejecuta bajo `mod_php`/Apache.

### 3. Obtener commit inicial

Ejecutar:

```text
git rev-parse --short HEAD
```

El resultado se almacena como `before_commit`.

Todos los comandos Git deben incluir:

```text
-c safe.directory=<base_path>
```

Esto evita el error `dubious ownership` cuando el repositorio pertenece a otro usuario del sistema.

### 4. Fetch

Ejecutar:

```text
git fetch <remote> <branch>
```

Un fallo es crítico y finaliza con `500`.

### 5. Pull fast-forward

Ejecutar:

```text
git pull --ff-only <remote> <branch>
```

No usar `--force`, `reset --hard`, `checkout --force` ni reescribir historial.

Si existen commits locales o divergencias que no permiten fast-forward, el deploy debe fallar y conservar el estado local.

### 6. Obtener commit final y archivos modificados

Ejecutar:

```text
git rev-parse --short HEAD
git diff --name-only <before_commit> <after_commit>
```

Si los commits son iguales, `changed_files` debe ser un arreglo vacío.

Esta lista permite decidir si se deben sincronizar dependencias o compilar frontend.

### 7. Dependencias PHP

Instalar Composer cuando:

- cambió `composer.json`;
- cambió `composer.lock`;
- no existe el directorio `vendor`.

Comando:

```text
composer install --no-interaction --prefer-dist --optimize-autoloader
```

Si no hay cambios y existe `vendor`, el paso debe marcarse como `skipped`.

En la implementación actual, la ausencia de Composer devuelve un paso `warning`, no detiene el pipeline.

### 8. Dependencias y assets frontend

Si npm no existe, devolver un paso `info` indicando que los assets compilados deben estar confirmados en Git, especialmente:

- `public/css/`;
- `public/build/`.

Determinar cambios frontend si alguno de estos archivos cambia:

```text
package.json
package-lock.json
vite.config.js
tailwind.config.js
resources/css/*
resources/js/*
resources/views/*
```

Si no hay cambios frontend y existe `public/build/manifest.json`, marcar `skipped`.

Si es necesario preparar frontend:

```text
npm ci
```

Usar `npm install` solo si no existe `package-lock.json`.

Después ejecutar:

```text
npm run build
```

En la implementación actual, un error de instalación o build se registra en el paso, pero no detiene los pasos posteriores.

Para una variante más estricta en otro proyecto, convertir cualquier error de Composer o npm en fallo crítico si el servidor depende de artefactos generados localmente.

### 9. Migraciones

Ejecutar:

```text
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
```

El error de `migrate` es crítico y debe devolver `500`.

El endpoint acepta el parámetro `migrate`, y el controlador lo pasa como `force_migrate`. En la implementación actual, las migraciones se ejecutan siempre; `force_migrate` y `changed_files` no alteran esa decisión.

Si el proyecto destino necesita migraciones condicionales, adaptar `syncMigrations()` para ejecutarlas únicamente cuando haya archivos nuevos en `database/migrations/` o cuando `force_migrate` sea verdadero.

### 10. Migraciones legacy

Este proyecto contiene una compatibilidad específica:

```php
$legacyMigrations = [
    '2026_05_12_221050_create_estado_gestacions_table' => 'estados_gestacion',
];
```

Antes de `migrate`, se comprueba:

- si existe la tabla física;
- si existe la fila en `migrations`;
- si la tabla existe pero la fila no, se inserta el nombre de la migración con un nuevo batch.

Esta sección no es genérica. Al replicar en otro proyecto:

- eliminarla si no hay ese problema histórico;
- reemplazar la migración y tabla por las que realmente correspondan;
- no marcar migraciones como ejecutadas sin confirmar que su esquema físico coincide.

No copiar esta lista ciegamente.

### 11. Enlace `public/storage`

Si `public/storage` no existe:

```text
php artisan storage:link --no-interaction
```

Si existe, marcar `skipped`.

En la implementación actual, un error del enlace se reporta pero no detiene el pipeline.

### 12. Limpiar cachés

Ejecutar:

```text
php artisan optimize:clear --no-interaction
```

Este paso es crítico. Un fallo termina el despliegue con `500`.

No ejecutar únicamente `cache:clear`; `optimize:clear` elimina también caches de configuración, rutas, vistas y otros artefactos optimizados aplicables.

### 13. Reiniciar colas

Ejecutar:

```text
php artisan queue:restart --no-interaction
```

El comando ordena el reinicio a workers administrados por el proceso de colas. No arranca un worker si todavía no existe.

En la implementación actual, un error de `queue:restart` se reporta pero no vuelve crítico el deploy.

### 14. Construir respuesta final

Mensaje si no cambió el commit:

```text
El servidor ya estaba actualizado. Cachés limpiadas y verificaciones completadas.
```

Mensaje si cambió:

```text
Actualización completada correctamente.
```

Registrar:

```text
Log::info('Deploy ejecutado correctamente', [...])
```

En error:

```text
Log::error('Error en deploy', [...])
```

No registrar el token ni la firma HMAC.

## Ejecución de comandos

Usar `Symfony\Component\Process\Process`:

```php
$process = new Process(
    $command,       // arreglo: ['php', 'artisan', ...]
    base_path(),
    null,
    null,
    $timeout
);

$process->run();
```

Tiempo máximo general esperado: aproximadamente `300` segundos.

Timeouts de referencia:

- comando normal: `180` segundos;
- Composer: `300` segundos;
- npm install/build: `300` segundos;
- localizador de binario: `10` segundos.

Combinar stdout y stderr para mostrar los mensajes completos en el resultado.

## Vista HTML

La vista debe:

- tener su propio HTML completo;
- funcionar sin autenticación;
- no cargar datos sensibles;
- usar Blade para leer `$result`;
- mostrar cada salida dentro de `<pre>`;
- usar `word-break` o `overflow-x` para salidas largas;
- distinguir visualmente `ok`, `error`, `warning`, `info` y `skipped`.

No incluir el token en enlaces, formularios, HTML o JavaScript.

## Uso manual

### GET con cabecera segura

```bash
curl -H "X-Deploy-Token: SECRETO" \
  "https://dominio.example/deploy"
```

### POST JSON

```bash
curl -X POST \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Deploy-Token: SECRETO" \
  "https://dominio.example/deploy?migrate=1"
```

## Configuración de GitHub Webhook

En el repositorio:

1. Abrir **Settings → Webhooks → Add webhook**.
2. URL:

   ```text
   https://dominio.example/deploy
   ```

3. Content type: `application/json`.
4. Secret: el mismo valor configurado como `DEPLOY_TOKEN`.
5. Seleccionar el evento requerido, normalmente `push`.
6. Filtrar el evento en GitHub o validar la rama en el controlador si solo debe desplegarse una rama específica.

La implementación actual valida la firma HMAC, pero no valida explícitamente `ref`. El remoto y rama de despliegue se toman de configuración, no del payload.

Si un webhook de cualquier rama no debe provocar deploy, agregar una validación del campo `ref` antes de llamar al servicio.

## Requisitos del servidor

- Laravel y PHP instalables.
- CLI de PHP accesible por el usuario web.
- Git instalado.
- Repositorio ya clonado y con `.git`.
- Remoto Git accesible desde el servidor.
- Credenciales Git configuradas de forma no interactiva.
- Permisos de escritura en:
  - raíz del repositorio para `git pull`;
  - `storage/`;
  - `bootstrap/cache/`;
  - `public/storage` o su directorio padre;
  - `node_modules` y `public/build` si se compila frontend;
  - `vendor` si Composer instala.
- Directorio `storage/framework` existente y escribible para `deploy.lock`.
- Base de datos accesible para migraciones.
- Extensiones PHP requeridas por Laravel y los paquetes del proyecto.
- Si Composer y npm no están disponibles, el proyecto debe confirmar en Git los artefactos necesarios.

## Preparación inicial recomendada

1. Clonar el repositorio en el servidor.
2. Crear `.env` y configurar aplicación, base de datos, correo y deploy.
3. Configurar Git remoto y credenciales.
4. Confirmar que el usuario web puede ejecutar Git sin pedir contraseña.
5. Confirmar que el repositorio está limpio y en la rama configurada.
6. Instalar dependencias PHP.
7. Ejecutar las migraciones iniciales manualmente si corresponde.
8. Compilar frontend o confirmar que `public/build` está versionado.
9. Confirmar permisos de `storage` y `bootstrap/cache`.
10. Configurar el webhook.
11. Revisar la primera respuesta completa antes de usarlo en automático.

## Seguridad obligatoria

- Usar HTTPS.
- Usar un token largo y aleatorio.
- No registrar ni exponer el token.
- Comparar secretos en tiempo constante con `hash_equals`.
- Limitar acceso de red al endpoint si es posible.
- No permitir que remoto, rama o comando vengan directamente del request.
- Ejecutar con el menor privilegio posible.
- No permitir shell libre ni eval.
- Pasar comandos como arreglos de argumentos.
- Mantener `git pull --ff-only`.
- Conservar el lock exclusivo.
- Configurar timeout.
- No incluir secretos de `.env` en las respuestas.
- Validar la rama del webhook si es relevante.
- Rotar `DEPLOY_TOKEN` cuando sea necesario.
- Considerar rate limiting adicional en la ruta.

## Comportamientos que deben considerarse al adaptar

1. No hay rollback automático.
   - Si Git y algunas tareas anteriores terminan, y una etapa posterior falla, los cambios de código pueden haber quedado aplicados.
2. No se crea un backup automático de base de datos.
   - Agregarlo si el entorno lo necesita.
3. Los pasos no críticos de la implementación actual no abortan todo el deploy.
   - Composer ausente.
   - error del build frontend.
   - storage link.
   - queue restart.
4. Migraciones siempre se ejecutan actualmente.
5. Se debe evaluar si conviene ejecutar `php artisan config:cache` o `php artisan optimize` al final.
6. `queue:restart` requiere un supervisor/process manager para que los workers vuelvan a iniciar.
7. Rutas Windows existentes en el código original solo son ejemplos y deben reemplazarse.
8. La sincronización de migraciones legacy es específica de este repositorio.
9. El endpoint no ejecuta pruebas automáticas.

## Casos que debe cubrir una prueba unitaria o de feature

No invocar el deploy real en estas pruebas; simular `DeployService`.

Casos mínimos:

1. `GET /deploy` sin token devuelve `403`.
2. `POST /deploy` sin token devuelve `403`.
3. Token incorrecto devuelve `403`.
4. Token vacío en configuración devuelve `503`.
5. GET con token válido devuelve HTML.
6. POST con `X-Deploy-Token` devuelve JSON.
7. POST con firma HMAC válida llama al servicio.
8. El valor de `migrate=1` llega como `force_migrate => true`.
9. El estado HTTP del servicio se conserva.
10. CSRF no bloquea POST `/deploy`.

Los tests deben mockear el servicio para evitar Git, Composer, npm, migraciones y reinicio de colas.

## Criterios de aceptación

La réplica queda completa cuando:

- existe el endpoint `GET|POST /deploy`;
- la ruta no requiere login;
- el POST no falla por CSRF;
- el token ausente o incorrecto se rechaza;
- la firma HMAC de GitHub funciona;
- dos deploys simultáneos no se ejecutan;
- Git usa `fetch` y `pull --ff-only`;
- los commits y archivos cambiados se muestran;
- Composer y npm se ejecutan según los cambios;
- las migraciones se ejecutan de forma controlada;
- los cachés se limpian;
- `public/storage` se crea cuando falta;
- la respuesta JSON conserva todos los campos definidos;
- la vista HTML muestra mensaje, commits, archivos y pasos;
- los errores quedan registrados;
- ningún secreto queda versionado ni devuelto al cliente;
- el despliegue funciona con los binarios y permisos del servidor destino.

## Prompt breve reutilizable

Si solo vas a entregar este archivo a otra IA, usa este texto:

> Implementa un módulo de despliegue automático en este proyecto siguiendo exactamente la especificación de `deploy.md`. Conserva el contrato HTTP y de respuesta. Adapta rutas, binarios, rama, comandos frontend, permisos y migraciones legacy al framework y servidor de este repositorio. No agregues secretos al código. No cambies el histórico Git con reset/force. Implementa primero los archivos y luego indícame cómo configurar `.env`, GitHub Webhook y permisos del servidor.
