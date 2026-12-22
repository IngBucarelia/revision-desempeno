# Sistema de Revisión de Desempeño y Gestión Disciplinaria

Aplicación web empresarial desarrollada en **Laravel 12** para la gestión integral de talento humano, evaluaciones de desempeño, procesos disciplinarios (faltas, descargos, cuestionarios dinámicos, llamados de atención), zona de gestación, novedades contractuales, prórrogas, *Otrosí*, inasistencias, suspensiones, reportería PDF y trazabilidad administrativa.

> **Contexto operativo:** Configurado con zona horaria `America/Bogota` y orientado a procesos internos de Gestión Humana, SST, Jefaturas y Gerencia (con actas y formularios adaptados a *Palmas Oleaginosas Bucarelia S.A.S.*).

---

## Tabla de Contenidos

- [1. Propósito del Aplicativo](#1-propósito-del-aplicativo)
- [2. Stack Tecnológico](#2-stack-tecnológico)
- [3. Base de Datos y Modelo de Datos](#3-base-de-datos-y-modelo-de-datos)
- [4. Roles y Control de Acceso](#4-roles-y-control-de-acceso)
- [5. Módulos y Cómo Funciona](#5-módulos-y-cómo-funciona)
- [6. Despliegue Automático (`/deploy`)](#6-despliegue-automático-deploy)
- [7. Estructura del Proyecto](#7-estructura-del-proyecto)
- [8. Instalación y Puesta en Marcha](#8-instalación-y-puesta-en-marcha)

---

## 1. Propósito del Aplicativo

El sistema centraliza y digitaliza los flujos críticos del área de Talento Humano y Operaciones:

- **Evaluar el desempeño de trabajadores** mediante un flujo secuencial entre áreas (Gestión Humana → Jefe Inmediato → SST → Gerencia) previo a renovaciones o terminaciones de contrato, con recordatorios automáticos por correo electrónico.
- **Gestionar procesos disciplinarios completos** desde el reporte de la falta hasta la citación, cuestionarios dinámicos, acta de descargos (respuestas en JSON, testigos y firmas), primera decisión, apelación y decisión final.
- **Registrar llamados de atención, recordatorios, inasistencias y suspensiones**, incluyendo constancia de recibido en llamados y cargas masivas desde Excel/CSV.
- **Administrar la Zona de Gestación** para el seguimiento de trabajadoras o beneficiarias en estado de gestación.
- **Controlar novedades contractuales**: prórrogas con preaviso, generación de *Otrosí*, renovaciones (`R`), cambios de contrato (`C`) y desvinculaciones (`D`).
- **Centralizar la hoja de vida del empleado**: datos contractuales, seguridad social (EPS, pensión, ARL, cesantías, caja de compensación), banco, tallas de dotación e historial disciplinario consolidado.
- **Generar reportes y PDFs** individuales o múltiples por rango de fechas/filtros, fusionando formatos dinámicos con soportes PDF adjuntos, y registrar auditoría de movimientos.

---

## 2. Stack Tecnológico

| Capa | Tecnología / Paquete | Uso en el proyecto |
| :--- | :--- | :--- |
| **Lenguaje** | PHP `^8.2` | Lógica de servidor |
| **Framework Backend** | Laravel Framework `^12.0` | Enrutamiento, MVC, Eloquent ORM, comandos Artisan, correo y colas |
| **Autenticación** | Laravel Breeze `^2.3` | Login, registro, recuperación de contraseña, perfil y verificación |
| **Frontend / Vistas** | Blade + Vite `^6.0.11` | Renderizado de vistas y assets compilados (`public/build/`) |
| **Estilos y JS** | Tailwind CSS `^3.1.0`, Alpine.js `^3.4.2`, Bootstrap 5.3, jQuery 3.6 | Interfaz, modales, pestañas, acordeones, buscador en menú y AJAX |
| **Generación y Fusión PDF** | `barryvdh/laravel-dompdf` `^3.1` + `setasign/fpdi` `^2.6` (`setasign/fpdf`) | Generación de actas/reportes individuales o múltiples y fusión con PDFs de evidencia |
| **Carga Masiva** | `maatwebsite/excel` `^3.1` (`phpoffice/phpspreadsheet`) | Importación desde Excel (`.xlsx`, `.xls`) y `.csv` |
| **Notificaciones** | Laravel Mail (SMTP) + enlaces `wa.me` | Avisos disciplinarios, recordatorios de revisiones pendientes y WhatsApp |
| **Pruebas y Calidad** | Pest `^3.7`, Laravel Pint `^1.13` | Testing (`tests/Unit/DeployRouteTest.php`, Breeze tests) y formateo |

---

## 3. Base de Datos y Modelo de Datos

### Motor y Configuración

- **Tipo de BD:** Relacional — **MySQL** (`DB_CONNECTION=mysql`, base de datos `revision_desempeno`, puerto `3306`, codificación `utf8mb4` en `.env` y `config/database.php`).
  > *Nota:* `.env.example` define `sqlite` como valor de plantilla base; en despliegue con XAMPP/MySQL se configura `DB_CONNECTION=mysql`.
- **Servicios respaldados en BD:**
  - Sesiones: `SESSION_DRIVER=database` (tabla `sessions`)
  - Caché: `CACHE_STORE=database` (tablas `cache`, `cache_locks`)
  - Colas de trabajo: `QUEUE_CONNECTION=database` (tablas `jobs`, `job_batches`, `failed_jobs`)

### Tablas Principales

| Dominio | Tablas | Descripción |
| :--- | :--- | :--- |
| **Seguridad y Sistema** | `users`, `roles`, `password_reset_tokens`, `sessions`, `cache`, `jobs` | Usuarios del sistema, asignación de `role_id`, recuperación de clave, sesiones y colas |
| **Empleados y Hoja de Vida** | `empleados`, `detalle_empleados` | Datos básicos/contractuales (`codigo` = cédula), jefe inmediato, seguridad social y dotación |
| **Catálogos / Maestros** | `banco` (`bancos`), `entidades_eps`, `entidades_pension`, `entidades_cesantias`, `entidades_caja_comp`, `entidades_arp`, `clases_faltas`, `tipo_faltas` | Entidades financieras, seguridad social y clasificación de faltas |
| **Revisión de Desempeño** | `revision_desempenos` | Evaluación multi-etapa con campos, cumplimiento y firmas de GH, SST, Jefe y Gerencia |
| **Contratación y Gestación** | `prorrogas`, `otrosis`, `novedades_contrato`, `inasistencias`, `suspensiones`, `estados_gestacion` | Preavisos, prórrogas, *Otrosí*, novedades (`D`, `R`, `C`), ausencias, suspensiones y gestación |
| **Disciplinario y Cuestionarios** | `faltas_disciplinarias`, `descargos`, `cuestionarios`, `preguntas`, `respuestas`, `llamados_atencion`, `recordatorios` | Faltas, descargos (campos JSON `respuestas` y `testigos`), cuestionarios dinámicos, llamados y recordatorios |
| **Auditoría / Historial** | `movimientos_revision`, `movimientos_procesos`, `movimientos_llamados`, `movimientos_novedades`, `movimientos_otrosi` | Registro de usuario, acción y fecha/hora sobre cada movimiento |

---

## 4. Roles y Control de Acceso

El control de acceso combina el middleware `auth`, el middleware `role` (`App\Http\Middleware\RoleMiddleware`) y validaciones por `role_id` en vistas (`dashboard.blade.php`, `RevisionDesempeno.blade.php`, `sidebar.blade.php`) y controladores (`RevisionDesempenoController`):

| `role_id` | Perfil funcional en vistas/controladores | Acceso principal en el sistema |
| :---: | :--- | :--- |
| `1` | **Administrador** | Acceso total a todos los módulos, bandeja única de revisión, historiales, reportes, recordatorios por correo, zona de gestación y usuarios. |
| `2` | **Gestión Humana** | Revisiones (crear, bandeja única con GH, Jefe y terminadas, movimientos, reportes y recordatorios), Faltas Disciplinarias (gestión completa), Llamados/Recordatorios, *Otrosí*, Empleados y Colaboradores. |
| `3` | **SST** | Bandeja única de Revisión de Desempeño con alcance a los pendientes SST asignados. |
| `9`, `10`, `11`, `13` | **Roles operativos / Jefaturas / SST** | Acceso segmentado según `sidebar.blade.php` y `dashboard.blade.php`: creación/reporte de faltas y llamados (`9`, `10`, `11`, `13`) y bandeja única de revisión con alcance SST (`11`, `13`) y Jefe (`10`, `13`). El rol `9` tiene lectura general sin acciones de edición. |
| `12` | **Dirección / Gerencia / Supervisión ampliada** | Acceso en `sidebar.blade.php` y `dashboard.blade.php` a la bandeja completa de Revisiones (incluida Gerencia, terminadas y reportes), Faltas/Llamados (creación), Zona de Gestación, Novedades de Contrato, *Otrosí*, Empleados y Colaboradores. |

> *Nota:* La bandeja `/revision_desempeno` aplica el alcance por rol automáticamente. Las rutas antiguas de listados redirigen a esta bandeja y los paneles históricos fueron retirados.

---

## 5. Módulos y Cómo Funciona

### 5.1. Revisión de Desempeño (`RevisionDesempenoController`)

Funciona como un **flujo de aprobación secuencial** controlado por la columna `estado`:

```
Creación (estado: gh)
   │
   ▼
[1. Gestión Humana]  ──► Consulta AJAX de faltas, llamados, sanciones, inasistencias y suspensiones por cédula.
   │                     Registra observaciones y firma digital (imagen).
   ▼ (estado: jefe)
[2. Jefe Inmediato]  ──► Evalúa labor actual, calidad, cumplimiento, productividad y relaciones;
   │                     firma y asigna el responsable de SST.
   ▼ (estado: sst)
[3. SST]             ──► Evalúa cumplimiento SG-SST y hábitos/comportamientos; firma y pasa a Gerencia.
   │
   ▼ (estado: gerencia)
[4. Gerencia]        ──► Define autorización final (`gerencia_cumple`: `si` / `no`), firma y cierra.
   │
   ▼ (estado: terminado)
[Bandeja única]      ──► Clasificación en "Sí cumple" / "No cumple", PDF individual/múltiple por rango de fechas y modal para generar/vincular un Otro sí cuando la revisión sí cumple.
```

> **Compatibilidad:** los estados históricos `diligenciado_gh` y `diligenciado_sst` se leen como `jefe` y `gerencia`, respectivamente. El resultado `gerencia_cumple` se unifica internamente en `si` / `no` y `null` (pendiente).

- **Recordatorios automáticos de pendientes:**
  - Desde la interfaz mediante el botón **Enviar recordatorio** (`POST /revision-desempeno/enviar-recordatorios`).
  - Por consola Artisan mediante el comando `php artisan revisiones:notificar-pendientes` (`App\Console\Commands\NotificarRevisionesPendientes`), enviando `RevisionesPendientesMail` a cada responsable con revisiones pendientes.
- **Reportería PDF (`reporte`, `generarPdfSeleccion`, `pdfRango`):** Búsqueda por rango de fechas/estado y exportación de múltiples revisiones en un solo PDF.

### 5.2. Faltas Disciplinarias, Cuestionarios y Descargos (`FaltaDisciplinariaController`, `CuestionarioController`, `PreguntaController`, `RespuestaController`)

Opera mediante una máquina de estados numérica (`estado`):

1. **Estado `1` — Por Gestionar:** Registro de la falta (manual o importación CSV/Excel).
2. **Fase 1 → Estado `2` — En Descargos:** GH registra comentarios iniciales y fecha/hora de citación. Redirige a **Aviso** (`/aviso/{id}`) para notificar por **correo electrónico** (`CustomEmail`) o **WhatsApp** (`wa.me`).
3. **Fase 2 → Estado `3` — Descargos Presentados / Por Tomar Decisión:**
   - Permite asociar **cuestionarios dinámicos** (`cuestionarios`, `preguntas`, `respuestas`) por falta disciplinaria.
   - El formulario de descargos (`/faltas-disciplinarias/{id}/formulario-descargos`) almacena respuestas en formato JSON (`respuestas`), arreglo de `testigos` y firmas en `descargos`, generando el PDF `acta-descargos-{codigo}.pdf`.
4. **Estado `4` — Primera Decisión:** Registro de compromiso, llamado de atención, sanción o terminación de contrato.
5. **Estado `5` — En Apelación:** Registro de la apelación presentada por el trabajador.
6. **Estado `6` — Decisión Final:** Registro de la respuesta a la apelación y cierre del proceso.
7. **Estado `0` — Desactivada:** Borrado lógico conservando historial en `movimientos_procesos`.

Incluye además búsqueda por filtros y generación de PDF individual o múltiple (`/faltas/reporte`, `/faltas/reporte/pdf`) y fusión de evidencias PDF con **FPDI**.

En la citación y formulación de cargos se utiliza la firma registrada de la directora de Gestión Humana. Si falta, ella puede cargarla desde la citación; se guarda en su usuario para reutilizarla. Al abrir o descargar cualquier citación, se genera en memoria una copia con el formato actual y la firma, sin modificar el PDF original, el expediente ni su notificación.

### 5.3. Llamados de Atención y Recordatorios (`LlamadoAtencionController`, `RecordatorioController`)

- Registro validando que el trabajador (`documento`) y quien notifica (`documento_notificacion`) existan en `empleados`.
- Carga de evidencia PDF, firma de notificación, **constancia de recibido** (`/llamados-atencion/{id}/recibido`), reporte por filtros con PDF múltiple (`/llamados/reporte`) y auditoría en `movimientos_llamados`.
- Gestión CRUD de recordatorios.

### 5.4. Zona de Gestación (`EstadoGestacionController`)

- Gestión de casos de gestación (`/gestacion`): registro por cédula del trabajador y nombre de la beneficiaria/trabajadora, seguimiento de estado (`GESTACIÓN`, caso `EN PROCESO` / `NACIO`, etc.), fecha de nacimiento e inhabilitación lógica (`POST /gestacion/{id}/inhabilitar`) sin eliminar registros.

### 5.5. Empleados, Prórrogas, Otrosí, Novedades, Inasistencias y Suspensiones

- **Empleados (`EmpleadoController`, `DetalleEmpleadoController`):** CRUD, perfil consolidado (`/mi-perfil`), listado por rol y ficha extendida (`detalle_empleados`: pensión, EPS, cesantías, caja, ARL, banco, cuenta y dotación).
- **Prórrogas (`ProrrogaController`):** Control de preavisos y vencimientos con código consecutivo (`PRR-0001`, etc.).
- **Otrosí (`OtrosiController`):** Renovaciones vinculadas al trabajador/revisión, generación desde revisiones terminadas que sí cumplen, consulta del origen en ambas bandejas, verificación por cédula, PDF e historial (`movimientos_otrosi`).
- **Novedades de Contrato (`NovedadContratoController`):** Registro de novedades tipo `D` (Desvinculación), `R` (Renovación) y `C` (Cambio de contrato), validación previa, PDF y auditoría (`movimientos_novedades`).
- **Inasistencias y Suspensiones (`InasistenciasController`, `SuspensionesController`):** Control de ausencias y suspensiones por cédula y código de falta.

### 5.6. Importación Masiva (Excel / CSV)

| Módulo | Ruta | Controlador |
| :--- | :--- | :--- |
| **Empleados** | `/empleados/importar` | `EmpleadoImportController` |
| **Procesos Disciplinarios** | `/procesos/importar` | `ProcesoDisciplinarioImportController` |
| **Llamados de Atención** | `/llamados/importar` | `LlamadoImportController` |
| **Prórrogas** | `/prorrogas/importar/form` | `ProrrogaImportController` |
| **Inasistencias** | `/inasistencias/importar/form` | `InasistenciaImportController` |
| **Suspensiones** | `/suspensiones/importar/form` | `SuspensionImportController` |

### 5.7. Maestros / Catálogos

Rutas tipo `resource` para administrar `bancos`, `eps`, `pension`, `cesantia`, `arp`, `cajacomp`, `clases_faltas`, `tipo_faltas` y `usuarios`.

---

## 6. Despliegue Automático (`/deploy`)

El proyecto incorpora `DeployController` y `DeployService` (`routes/web.php` → `GET|POST /deploy`, exento de verificación CSRF en `bootstrap/app.php`) para actualizar una instancia de servidor desde GitHub:

- Protegido mediante `DEPLOY_TOKEN` en `.env` (`config/services.php` → `services.deploy.token`), aceptando token vía cabecera `X-Deploy-Token`, Bearer token, parámetro `token` o firma HMAC `X-Hub-Signature-256`.
- Ejecuta bajo lock exclusivo (`storage/framework/deploy.lock`): `git fetch`, `git pull --ff-only`, migraciones (si aplica / parámetro `migrate`) y limpieza de cachés, devolviendo JSON o la vista `deploy/result.blade.php`.

---

## 7. Estructura del Proyecto

```text
revision_desempeno/
├── app/
│   ├── Console/Commands/       # NotificarRevisionesPendientes.php
│   ├── Http/
│   │   ├── Controllers/        # Controladores de módulos, Auth/ y DeployController.php
│   │   ├── Middleware/         # Authenticate, RoleMiddleware, VerifyCsrfToken, etc.
│   │   └── Requests/           # LoginRequest, ProfileUpdateRequest
│   ├── Imports/                # EmpleadosImport, LlamadosImport, ProcesosDisciplinariosImport
│   ├── Mail/                   # CustomEmail, FaltaDisciplinariaCreada, RevisionesPendientesMail
│   ├── Models/                 # 32 modelos Eloquent
│   └── Services/               # DeployService.php
├── bootstrap/                  # app.php (rutas, comandos y excepción CSRF para /deploy)
├── config/                     # database.php, mail.php, services.php (configuración deploy), etc.
├── database/
│   ├── migrations/             # 35 archivos de migración
│   └── seeders/                # DatabaseSeeder.php
├── public/
│   ├── build/                  # Assets Vite compilados y manifest.json
│   ├── css/                    # estilos.css, css_dascboard.css
│   ├── images/                 # Logotipos, encabezados/footers PDF e imágenes de dashboard
│   └── storage/                # Firmas digitales y PDFs adjuntos
├── resources/
│   ├── css/ & js/              # Entrada Vite (Tailwind + Alpine + Axios)
│   └── views/                  # Vistas Blade por módulo (incluye cuestionarios/, gestacion/, deploy/)
├── routes/
│   ├── web.php                 # Rutas web principales y endpoint /deploy
│   ├── auth.php                # Rutas de autenticación Breeze
│   └── console.php             # Comandos Artisan
├── tests/                      # Pruebas Pest/PHPUnit (incluye tests/Unit/DeployRouteTest.php)
├── composer.json               # Dependencias PHP y script `dev`
└── package.json                # Dependencias Node / Vite
```

---

## 8. Instalación y Puesta en Marcha

### Requisitos previos

- **PHP >= 8.2** (con extensiones `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `xml`, `zip`)
- **Composer**
- **Node.js y npm**
- **MySQL / MariaDB** (por ejemplo **XAMPP**)

### Pasos de instalación

1. **Ubicar el proyecto** en el directorio de trabajo (ej. `c:\xampp\htdocs\revision_desempeno`).
2. **Instalar dependencias:**
   ```bash
   composer install
   npm install
   ```
3. **Configurar variables de entorno:**
   Copia `.env.example` a `.env` (si aún no existe) y ajusta MySQL, zona horaria, SMTP y despliegue:
   ```env
   APP_NAME="Revisión Desempeño"
   APP_URL=http://localhost
   APP_TIMEZONE=America/Bogota

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=revision_desempeno
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=database
   QUEUE_CONNECTION=database
   CACHE_STORE=database

   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=465
   MAIL_USERNAME=tu_correo@dominio.com
   MAIL_PASSWORD=tu_clave_de_aplicacion
   MAIL_ENCRYPTION=TLS
   MAIL_FROM_ADDRESS=tu_correo@dominio.com
   MAIL_FROM_NAME="Notificaciones"

   DEPLOY_TOKEN=
   DEPLOY_REMOTE=origin
   DEPLOY_BRANCH=main
   ```
4. **Generar clave y ejecutar migraciones:**
   Crea la base de datos `revision_desempeno` en MySQL y ejecuta:
   ```bash
   php artisan key:generate
   php artisan migrate
   ```
   > **Importante:** Verifica que la tabla `roles` contenga los roles configurados en el sistema y exista al menos un usuario administrador en `users`.
5. **Compilar assets y ejecutar:**
   - Producción / build estático:
     ```bash
     npm run build
     ```
   - Entorno de desarrollo completo (servidor PHP, colas, Pail y Vite en paralelo según `composer.json`):
     ```bash
     composer run dev
     ```
   - Comando Artisan de recordatorios pendientes:
     ```bash
     php artisan revisiones:notificar-pendientes
     ```
