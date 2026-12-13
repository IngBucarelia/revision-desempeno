# Patrón de Diseño: Módulos CRUD con Modales Iconos

## Visión General

Este documento describe el patrón de diseño estándar aplicado a todos los módulos del sistema **Revisión de Desempeño**. Cada módulo sigue una estructura consistente que incluye:

- Listado de registros en tabla con acciones por fila
- Modales para crear, editar y ver registros
- Botones de tabla como iconos (sin texto descriptivo)
- Navegación entre modales y tablas mediante atributos `command`/`commandfor`

---

## Módulos Alcanzados

Los siguientes módulos ya implementan este patrón:

1. **Zona de Gestación** (`resources/views/gestacion/`)
2. **Novedades de Contrato** (`resources/views/novedades_contrato/`)
3. **Otrosí** (`resources/views/otrosis/`)
4. **Empleados** (`resources/views/empleados/`)
5. **Llamados y Recordatorios / Reporte** (`resources/views/llamados_atencion/`)
6. **Faltas Disciplinarias** (`resources/views/faltas_disciplinarias/`)
7. **Colaboradores** (por implementar, seguirá el mismo patrón)

---

## Patrones Comunes

### 1. Contenedor de Panel y Estructura de la Tabla

**Regla clave de contenedor:** El `<section class="module-panel">` y su `<div class="module-tabpanel-inner">` **deben envolver juntos** la barra de filtros (`module-toolbar`), la tabla (`module-table-wrapper`) y la paginación (`module-pagination-bar`). Nunca se debe dejar la tabla flotando fuera de `.module-panel`.

Cada tabla de listado comparte la misma estructura base y atributos de accesibilidad (`role="region"`, `tabindex="0"`, `<caption>`):

```html
<section class="module-panel" aria-label="Listado y filtros">
  <div class="module-tabpanel-inner">
    <form class="module-toolbar" ...>...</form>

    <div tabindex="0" role="region" aria-labelledby="{modulo}-table-caption" class="module-table-wrapper">
      <table class="module-table module-table--compact" style="--col-label-2: '...'; --col-label-3: '...'; --col-label-4: '...'; --col-label-5: 'Acciones';">
        <caption id="{modulo}-table-caption" class="visually-hidden">Listado de registros</caption>
        <thead>
          <tr>
            <th scope="col">Empleado</th>
            <th scope="col">Campo 2</th>
            <th scope="col">Campo 3</th>
            <th scope="col">Campo 4</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($registros as $reg)
            ...
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="module-pagination-bar">...</div>
  </div>
</section>
```

**Columnas configurables** via estilo en línea `--col-label-N: 'etiqueta'` para el modo responsivo.
- La celda principal de empleado/trabajador usa `<th scope="row">` con `.table-user-cell` (avatar con iniciales + nombre con `.module-cell-ellipsis` + documento con `.table-user-email`).
- Las fechas en tabla se muestran formateadas como `d/m/Y` (ej. `24/10/2025`) con clase `table-mono`.
- Los estados usan `.table-pill` (`table-pill--emerald`, `table-pill--amber`, `table-pill--sky`, `table-pill--rose`, `table-pill--slate`).

### 2. Celdas de Usuario (Avatar + Nombre)

Cada fila tiene una celda de usuario estándar:

```html
<th scope="row">
  <div class="table-user-cell">
    <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
    <div class="table-user-details">
      <span class="module-cell-ellipsis" title="{{ $nombre }}">{{ $nombre }}</span>
      <span class="table-user-email" title="{{ $cedula }}">{{ $cedula }}</span>
    </div>
  </div>
</th>
```

### 3. Botones de Acción en la Tabla

Todos los botones de acción usan la clase `table-action-btn` y contienen solo un ícono SVG. Los comandos más comunes:

| Botón | Clase | Atributo `data-*` | Descripción |
|-------|-------|-------------------|-------------|
| **Ver** | `table-action-btn table-action-btn--view` | `data-view-gestion` / `data-view-empleado` / `data-view-otrosi` / `data-view-novedad` | Abre modal de vista |
| **Editar** | `table-action-btn table-action-btn--edit` | `data-edit-gestion` / `data-edit-empleado` / `data-edit-otrosi` / `data-edit-novedad` | Abre modal de edición |
| **Eliminar/Anular** | `table-action-btn table-action-btn--delete` | `data-delete-gestion` / `data-delete-empleado` / `data-delete-otrosi` | Formulario POST para inactivar |
| **Imprimir** | `table-action-btn table-action-btn--print` (solo Otrosí) | `href` con ruta de impresión | Abre PDF en nueva pestaña |

### 4. Modales (Dialogs)

Todos los modales siguen esta estructura consistente:

```html
<!-- Modal: Crear -->
<dialog
    id="modal-crear-{modulo}"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-crear-{modulo}-title"
    @if ($openCreateModal) data-auto-open="true" @endif
>
  <header class="corp-dialog-header">
    <h1 id="modal-crear-{modulo}-title" class="corp-dialog-title">Título del modal</h1>
    <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-{modulo}" data-close-dialog>
      <svg ...>×</svg>
    </button>
  </header>
  <form method="POST" action="{{ route('{modulo}.store') }}" class="corp-dialog-body" data-module-form>
    @csrf
    ...
    <footer class="corp-dialog-footer">
      <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-{modulo}" data-close-dialog>Cancelar</button>
      <button type="submit" class="corp-btn corp-btn--primary">Guardar</button>
    </footer>
  </form>
</dialog>

<!-- Modal: Editar -->
<dialog
    id="modal-editar-{modulo}"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-editar-{modulo}-title"
    @if ($openEditModal) data-auto-open="true" @endif
>
  ...
</dialog>

<!-- Modal: Ver/Detalle -->
<dialog id="modal-ver-{modulo}" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-{modulo}-title">
  ...
  <footer class="corp-dialog-footer corp-dialog-footer--padded">
    <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-{modulo}" data-close-dialog>Cerrar</button>
    <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
  </footer>
</dialog>
```

**Atributos clave:**
- `closedby="any"`: Cierra el modal al hacer clic fuera
- `data-auto-open="true"`: Se abre automáticamente cuando la variable de estado es verdadera
- `corp-dialog--wide`: Ancho consistente en todos los modales
- `corp-dialog-footer--padded`: Footer con padding en modal de vista

### 5. Apertura de Modales desde la Tabla

Los botones de la tabla abren modales usando el patrón de comandos de Alpine.js:

```html
<!-- Botón Ver -->
<button
    type="button"
    class="table-action-btn table-action-btn--view"
    aria-label="Ver registro de {modulo} de {{ $nombre }}"
    title="Ver detalle"
    data-view-{modulo}
    data-record='@json($payload)'
>
  <svg ...></svg>
</button>

<!-- Botón Editar -->
<button
    type="button"
    class="table-action-btn table-action-btn--edit"
    aria-label="Editar registro de {modulo} de {{ $nombre }}"
    title="Editar registro"
    data-edit-{modulo}
    data-record='@json($payload)'
>
  <svg ...></svg>
</button>
```

**JavaScript que maneja la apertura** (en el `@push('scripts')` del layout):

```javascript
document.addEventListener('click', (event) => {
    const viewButton = event.target.closest('[data-view-{modulo}]');
    if (viewButton) {
        currentViewData = parseData(viewButton);
        fillView(currentViewData);
        openDialog(viewDialog);
        return;
    }

    const editButton = event.target.closest('[data-edit-{modulo}]');
    if (editButton) {
        fillEdit(parseData(editButton));
        openDialog(editDialog);
        document.getElementById('edit-nombre-trabajador')?.focus();
    }
});
```

Las funciones `parseData`, `fillView`, `fillEdit`, y `openDialog` están definidas en el script y parsean el `data-record` JSON para poblar los campos del modal.

### 6. Estados/Estado de las Filas

Las filas pueden tener estilos condicionales basados en el estado del registro:

```html
<tr @if (! $reg->activo) style="opacity:0.7; background: rgba(0,0,0,0.03);" @endif>
```

O usar pills de estado con colores:

```html
<span class="table-pill {{ $casoClass }}">{{ $casoLabel }}</span>
```

Donde `$casoClass` usa clases como `table-pill--emerald`, `table-pill--sky`, `table-pill--rose`, `table-pill--slate`.

### 7. Filtros y Búsqueda

Cada módulo tiene filtros de búsqueda consistentes:

```html
<form class="module-toolbar" method="GET" action="{{ route('{modulo}.index') }}" data-server-filters>
  <input type="search" name="search" class="module-filter-input" ... data-filter-search>
  <select name="caso" class="module-filter-select" data-filter-select>
    <option value="">Todos los casos</option>
    ...
  </select>
  ...
</form>
```

### 8. Paginación

Patrón de paginación consistente con controles `module-page-btn`, páginas elípticas `module-page-ellipsis` y estado activo `aria-current="page"`.

### 9. Hero Section

Cada módulo tiene una sección hero consistente:

```html
<section class="module-hero" aria-labelledby="{modulo}-hero-title">
  <div class="module-hero-copy">
    <h1 id="{modulo}-hero-title" class="module-hero-title">{Título}</h1>
    <p class="module-hero-subtitle">{Descripción}</p>
  </div>
  <div class="module-hero-actions">
    <!-- En sub-vistas (ej. reportes), incluir botón de retorno al listado principal -->
    <a href="{{ route('{modulo}.index') }}" class="module-hero-cta module-hero-cta--secondary">
      <svg ...></svg>
      <span>Volver a {módulo}</span>
    </a>
    <button class="module-hero-cta">Nuevo registro</button>
    ...
  </div>
</section>
```

### 10. Estadísticas (Stats Grid)

Cada módulo muestra KPIs en un grid consistente:

```html
<section class="module-stats-grid" aria-label="Resumen de {modulo}">
  <article class="module-stat-card">
    <div class="module-stat-copy">
      <p class="module-stat-label">Registros</p>
      <p class="module-stat-value">{{ $total }}</p>
    </div>
    <span class="module-stat-icon module-stat-icon--emerald">
      <svg ...></svg>
    </span>
  </article>
  ...
</section>
```

Las íconos usan colores: `--emerald`, `--teal`, `--amber`, `--sky`, `--rose`.

---

## Patrones por Módulo

### Zona de Gestación

- Campos: cédula, nombre trabajador, nombre esposa/gestante, caso/estado, fechas, activo
- Casos: `EN PROCESO`, `NACIO`, `FALLECIMIENTO DEL BEBE`, `OTRO`
- Modales: `modal-crear-gestion`, `modal-editar-gestion`, `modal-ver-gestion`

### Novedades de Contrato

- Campos: cód. trabajador, nombre empleado, tipo de novedad (D/R/C), fecha novedad, fecha reporte
- Tipos: `D` = Desvinculación, `R` = Renovación, `C` = Cambio Modalidad
- Tiene vista de pestañas: `Novedades` / `Movimientos`
- Modales: `modal-crear-novedad`, `modal-editar-novedad`, `modal-ver-novedad`

### Otrosí

- Campos: cód. trabajador, fecha renovación, periodo, núm. prorrogas
- Acciones adicionales: botón "Imprimir PDF" en cada fila
- Modales: `modal-crear-otrosi`, `modal-editar-otrosi`, `modal-ver-otrosi`

### Empleados

- Campos: cédula, nombre, correo, teléfono, labor, rol, estado civil, número contrato, fechas
- Modales: `modal-crear-empleado`, `modal-editar-empleado`, `modal-ver-empleado`
- Acciones extra: botón "Importar" para Excel/CSV

### Llamados y Recordatorios / Reporte (`llamados_atencion/`)

- Vista principal (`index.blade.php`): pestañas `Llamados` y `Movimientos`, tabla con `.table-user-cell` (avatar + nombre + documento), clase de falta, fecha `d/m/Y`, pill de estado y acciones (`ver`, `editar`, `imprimir`, `desactivar`).
- Sub-vista de reporte (`reporte.blade.php`):
  - Botón en hero `Volver a llamados de atención` (`module-hero-cta--secondary`) hacia `route('llamados_atencion.index')`.
  - Filtros (`search`, `firma_notificacion`, `anio`), tabla con selección múltiple (`form="form-pdf-seleccionados"`), `.table-user-cell`, fecha `d/m/Y`, `.table-pill` (`Firmado` / `Pendiente`), acciones y paginación todo dentro de `.module-panel > .module-tabpanel-inner`.

### Faltas Disciplinarias (`faltas_disciplinarias/`)

- Menú lateral: enlace directo único **Faltas Disciplinarias** (`route('faltas_disciplinarias.index')`), sin submenús desplegables.
- Pestañas `Faltas Disciplinarias` y `Movimientos` dentro de `.module-panel` con `fix-filters.css` y `server-filters.js`.
- Filtros en barra: búsqueda (`search`), `estado` (`1..6` y `0`), `clase_falta`, `anio` y rango de fechas (`fecha_inicio`, `fecha_fin`).
- Tabla `.module-table--compact` agrupada por trabajador (un empleado aparece una sola vez):
  - Columnas: `Empleado` (solo avatar + nombre), `Cédula`, `# Contrato`, `Faltas` (badge desplegable para abrir/cerrar la lista de procesos de ese empleado), `Llamados` (conteo real en `llamados_atencion` con modal `#modal-llamados-trabajador`), `Última falta`, `Estado` y `Acciones`.
  - Cuando un trabajador tiene varias faltas, el botón de despliegue abre la subfila con cada proceso individual y sus acciones (`ver`, `gestionar etapa`, `editar`, `imprimir PDF`, `desactivar`).
- Modales (`corp-dialog corp-dialog--wide`):
  - `modal-crear-falta`: autocompletado de trabajador por cédula (`/buscar-empleado/{documento}`).
  - `modal-editar-falta`: edición completa de datos base de la falta.
  - `modal-ver-falta`: ficha completa con soportes PDF, descargos y decisiones.
  - `modal-gestionar-falta`: gestión contextual por etapa (`1` citación a descargos, `2` descargos/cuestionario, `3` decisión, `4` apelación, `5` respuesta a apelación).
  - `modal-llamados-trabajador`: lista de llamados de atención asociados a la cédula del trabajador.
  - `modal-importar-faltas`: guía de requisitos, tabla de columnas, descarga de plantilla CSV (`procesos.importar.plantilla`) y carga `.xlsx/.xls/.csv`.
  - `modal-eliminar-falta`: confirmación compacta de baja lógica.

### Colaboradores (Por implementar)

Seguirá el mismo patrón que empleados, pero con campos relevantes para el contexto de colaboradores externos. Campos esperados:
- Nombre, cédula, correo, rol/labor, fecha ingreso, estado
- Acciones: ver, editar, eliminar
- Modal de crear/editar/ver consistente con el patrón

---

## Resumen de Atributos HTML

| Atributo | Valor | Descripción |
|----------|-------|-------------|
| `command` | `show-modal` | Dispara apertura de modal (Alpine.js) |
| `commandfor` | `#modal-id` | Apunta al modal a abrir |
| `data-open-dialog` | `true` | Marca que se debe abrir automáticamente |
| `data-record` | `@json($payload)` | Datos del registro en JSON |
| `data-view-{modulo}` | `data-view-{modulo}` | Identificador para botón ver |
| `data-edit-{modulo}` | `data-edit-{modulo}` | Identificador para botón editar |
| `data-delete-{modulo}` | `data-delete-{modulo}` | Identificador para botón eliminar |
| `data-close-dialog` | `` | Cierra el modal actual |
| `data-auto-open` | `true` | Apertura automática del modal |
| `closedby` | `any` | Cierra al hacer clic fuera |
| `corp-dialog--wide` | clase CSS | Ancho consistente del modal |
| `corp-dialog-footer--padded` | clase CSS | Footer con padding |

---

## Iconografía de Botones

Los botones de tabla usan solo SVGs sin texto. Las icons usadas comúnmente:

- **Ver (eye)**: `<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" />`
- **Editar (pencil)**: `<path d="M12 20h9" /><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />`
- **Eliminar/Anular (trash)**: `<path d="M3 6h18" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />`
- **Imprimir (printer)**: `<path d="M6 9V2h12v7" /><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><rect x="6" y="14" width="12" height="8" rx="1" />`

---

## Directrices para Nuevos Módulos

Al crear un nuevo módulo (ej. colaboradores), seguir este checklist:

1. ✅ Estructura `x-app-layout` con `x-appbar` y `x-sidebar`
2. ✅ Sección hero con título y botón "Nuevo registro"
3. ✅ Tabla `module-table module-table--compact` con etiquetas `--col-label-N`
4. ✅ Columna de avatar/usuario en la primera celda
5. ✅ Botones de acción: view, edit, delete (condicional según activo)
6. ✅ Modales: crear, editar, ver con clase `corp-dialog corp-dialog--wide`
7. ✅ JavaScript de apertura de modales usando `data-view-xxx` / `data-edit-xxx`
8. ✅ Filtros de búsqueda con `data-filter-search` y `data-filter-select`
9. ✅ Paginación `module-pagination-bar` y `module-pagination-controls`
10. ✅ Estadísticas `module-stats-grid` y `module-stat-card`
11. ✅ Use pills de estado con colores consistentes (`table-pill--emerald`, etc.)
12. ✅ Formularios de modal con `@csrf` y campos `corp-input`, `corp-select`, `corp-dialog-body`
13. ✅ Botones de modal con `corp-btn corp-btn--primary` / `corp-btn corp-btn--secondary`

---
*Patrón generado el 2026-12-10 para el sistema Revisión de Desempeño.*