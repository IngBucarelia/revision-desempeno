# Patrón de Diseño para Módulos CRUD
## Palmas Oleaginosas Bucarelia S.A.S - Sistema de Revisión de Desempeño

---

## 📋 Índice
1. [Visión General](#visión-general)
2. [Estructura de Archivos](#estructura-de-archivos)
3. [Controlador](#controlador)
4. [Vista Blade](#vista-blade)
5. [CSS y JavaScript](#css-y-javascript)
6. [Rutas](#rutas)
7. [Modelos y Migraciones](#modelos-y-migraciones)
8. [Checklist de Implementación](#checklist-de-implementación)

---

## 🎯 Visión General

Este patrón de diseño se utiliza para crear módulos CRUD consistentes en todo el sistema. Cada módulo sigue una estructura "Liquid Glass" con:

- **Hero Section** con título, descripción y botones principales
- **Tarjetas de Estadísticas** (KPIs)
- **Sistema de Tabs** para organizar contenido (principal + movimientos)
- **Filtros Inteligentes** con debouncing automático
- **Tabla Responsive** con acciones como iconos
- **Modales** para ver, crear, editar
- **Paginación** elegante
- **Seguimiento de Movimientos** (auditoría)

### Módulos Implementados con este Patrón:
- ✅ Otrosí
- ✅ Novedades de Contrato
- ✅ Empleados
- ✅ Llamados y Recordatorios

---

## 📁 Estructura de Archivos

```
app/
├── Http/Controllers/
│   └── [Modulo]Controller.php          # Controlador principal
├── Models/
│   ├── [Modulo].php                    # Modelo principal
│   └── Movimiento[Modulo].php          # Modelo de auditoría
resources/views/
├── [modulo]/
│   ├── index.blade.php                 # Vista principal (OBLIGATORIA)
│   ├── create.blade.php                # Vista de creación (OPCIONAL - puede ser modal)
│   ├── edit.blade.php                  # Vista de edición (OPCIONAL - puede ser modal)
│   ├── show.blade.php                  # Vista de detalle (OPCIONAL - puede ser modal)
│   └── pdf.blade.php                   # Vista para PDF
public/
├── css/
│   ├── module-crud.css                 # Estilos compartidos (YA EXISTE)
│   └── fix-filters.css                 # Fix de filtros (YA EXISTE)
└── js/
    ├── module-crud.js                  # Funciones compartidas (YA EXISTE)
    └── server-filters.js               # Manejo de filtros (YA EXISTE)
routes/
└── web.php                             # Rutas del módulo
```

---

## 🎮 Controlador

### Estructura Básica del Método `index()`

```php
<?php

namespace App\Http\Controllers;

use App\Models\[Modulo];
use App\Models\Movimiento[Modulo];
use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class [Modulo]Controller extends Controller
{
    public function index(Request $request)
    {
        // 1. Determinar tab activo
        $activeTab = $request->input('tab') === 'movimientos' ? 'movimientos' : '[modulo_plural]';

        // 2. Obtener parámetros de filtro del tab principal
        $search = trim((string) $request->input('search', ''));
        $filtro1 = trim((string) $request->input('filtro1', ''));
        $anio = trim((string) $request->input('anio', ''));

        // 3. Query principal con filtros
        $registros = [Modulo]::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('campo1', 'LIKE', "%{$search}%")
                        ->orWhere('campo2', 'LIKE', "%{$search}%")
                        ->orWhereHas('empleado', function ($empleadoQuery) use ($search) {
                            $empleadoQuery->where('nombre', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->when($filtro1 !== '', function ($query) use ($filtro1) {
                $query->where('filtro1', $filtro1);
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_campo', (int) $anio);
            })
            ->orderByDesc('fecha_campo')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => '[modulo_plural]']);

        $registros->withPath(route('[modulo_plural].index'));

        // 4. Query de movimientos con filtros
        $movSearch = trim((string) $request->input('mov_search', ''));
        $movAccion = trim((string) $request->input('mov_accion', ''));
        $movAnio = trim((string) $request->input('mov_anio', ''));

        $movimientos = Movimiento[Modulo]::query()
            ->with(['usuario'])
            ->when($movSearch !== '', function ($query) use ($movSearch) {
                $query->where(function ($query) use ($movSearch) {
                    $query->where('codigo_registro', 'LIKE', "%{$movSearch}%")
                        ->orWhere('accion', 'LIKE', "%{$movSearch}%")
                        ->orWhereHas('usuario', function ($usuarioQuery) use ($movSearch) {
                            $usuarioQuery->where('name', 'LIKE', "%{$movSearch}%");
                        });
                });
            })
            ->when($movAccion !== '', function ($query) use ($movAccion) {
                $query->where('accion', $movAccion);
            })
            ->when($movAnio !== '' && ctype_digit($movAnio), function ($query) use ($movAnio) {
                $query->whereYear('fecha_hora', (int) $movAnio);
            })
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page_mov')
            ->withQueryString()
            ->appends(['tab' => 'movimientos']);

        $movimientos->withPath(route('[modulo_plural].index'));

        // 5. Calcular estadísticas
        $totalRegistros = [Modulo]::query()->count();
        $estadistica1 = [Modulo]::where('tipo', 'valor1')->count();
        $estadistica2 = [Modulo]::where('tipo', 'valor2')->count();
        $totalMovimientos = Movimiento[Modulo]::query()->count();

        // 6. Obtener años para filtros
        $anios = [Modulo]::query()
            ->whereNotNull('fecha_campo')
            ->selectRaw('YEAR(fecha_campo) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $aniosMovimientos = Movimiento[Modulo]::query()
            ->whereNotNull('fecha_hora')
            ->selectRaw('YEAR(fecha_hora) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        // 7. Obtener opciones de filtros
        $acciones = Movimiento[Modulo]::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

        $opcionesFiltro1 = [Modulo]::query()
            ->whereNotNull('filtro1')
            ->where('filtro1', '<>', '')
            ->distinct()
            ->orderBy('filtro1')
            ->pluck('filtro1');

        // 8. Empleados (si aplica)
        $empleados = Empleado::query()
            ->where('estado', 1)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre']);

        $empleadoPreseleccionado = null;
        if ($request->filled('empleado')) {
            $empleadoPreseleccionado = Empleado::query()
                ->where('codigo', $request->input('empleado'))
                ->first();
        }

        // 9. Retornar vista con todas las variables
        return view('[modulo_plural].index', compact(
            'registros',
            'movimientos',
            'empleados',
            'anios',
            'aniosMovimientos',
            'acciones',
            'opcionesFiltro1',
            'search',
            'filtro1',
            'anio',
            'movSearch',
            'movAccion',
            'movAnio',
            'activeTab',
            'totalRegistros',
            'estadistica1',
            'estadistica2',
            'totalMovimientos',
            'empleadoPreseleccionado'
        ));
    }

    // Métodos para registrar movimientos
    private function registrarMovimiento([Modulo] $registro, string $accion): void
    {
        Movimiento[Modulo]::create([
            '[modulo]_id' => $registro->id,
            'codigo_registro' => (string) $registro->id,
            'usuario_id' => Auth::id(),
            'accion' => $accion,
            'fecha_hora' => Carbon::now(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // validaciones...
        ]);

        $registro = [Modulo]::create($validated);

        $this->registrarMovimiento($registro, 'Creación');

        return redirect()
            ->route('[modulo_plural].index')
            ->with('success', 'Registro creado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $registro = [Modulo]::findOrFail($id);

        $validated = $request->validate([
            // validaciones...
        ]);

        $registro->update($validated);

        $this->registrarMovimiento($registro, 'Actualización');

        return redirect()
            ->route('[modulo_plural].index')
            ->with('success', 'Registro actualizado correctamente.');
    }

    public function destroy($id)
    {
        $registro = [Modulo]::findOrFail($id);
        $registroId = $registro->id;
        $registro->delete();

        Movimiento[Modulo]::create([
            '[modulo]_id' => $registroId,
            'codigo_registro' => (string) $registroId,
            'usuario_id' => Auth::id(),
            'accion' => 'Eliminación',
            'fecha_hora' => Carbon::now(),
        ]);

        return back()->with('success', 'Registro eliminado correctamente.');
    }
}
```

---

## 🎨 Vista Blade

### Estructura de `index.blade.php`

```blade
@php
    // 1. Variables de errores y modales
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = isset($editRecord) && $editRecord && ($editBag->any() || request()->filled('editar'));

    // 2. Funciones de formato
    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';

    // 3. Paginación principal
    $currentPage = $registros->currentPage();
    $lastPage = $registros->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    // 4. Paginación movimientos
    $movCurrentPage = $movimientos->currentPage();
    $movLastPage = $movimientos->lastPage();
    $movPageStart = max(1, $movCurrentPage - 2);
    $movPageEnd = min($movLastPage, $movCurrentPage + 2);

    // 5. Tab activo
    $isMainTab = $activeTab === '[modulo_plural]';
    
    // 6. Variables adicionales
    $editRecord = null;
@endphp

<x-app-layout title="[Título del Módulo] | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="[Sección]" title="[Título]" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            {{-- HERO SECTION --}}
            <section class="module-hero" aria-labelledby="[modulo]-hero-title">
                <div class="module-hero-copy">
                    <h1 id="[modulo]-hero-title" class="module-hero-title">[Título del Módulo]</h1>
                    <p class="module-hero-subtitle">
                        [Descripción breve del módulo y su funcionalidad]
                    </p>
                </div>

                <div class="module-hero-actions">
                    {{-- Botón secundario - Ver movimientos --}}
                    <button
                        type="button"
                        class="module-hero-cta module-hero-cta--secondary"
                        data-tab-target="tab-movimientos"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 3-6.7" />
                            <path d="M3 4v5h5" />
                            <path d="M12 7v5l3 2" />
                        </svg>
                        <span>Ver movimientos</span>
                    </button>

                    {{-- Botón principal - Nuevo registro --}}
                    <button
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-[modulo]"
                        data-open-dialog="modal-crear-[modulo]"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Nuevo [registro]</span>
                    </button>
                </div>
            </section>

            {{-- ESTADÍSTICAS --}}
            <section class="module-stats-grid" aria-label="Resumen de [módulo]">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">[Etiqueta Estadística 1]</p>
                        <p class="module-stat-value">{{ $totalRegistros }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            {{-- Icono SVG --}}
                        </svg>
                    </span>
                </article>

                {{-- Repetir para cada estadística (mínimo 4) --}}
                {{-- Colores disponibles: emerald, amber, rose, sky, teal --}}
            </section>

            {{-- TABS Y CONTENIDO --}}
            <section class="module-panel" aria-label="[Módulo] y movimientos">
                <div class="module-tabs" data-module-tabs>
                    {{-- TAB LIST --}}
                    <div class="module-tablist" role="tablist" aria-label="Secciones de [Módulo]">
                        <button
                            type="button"
                            id="tab-[modulo_plural]"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isMainTab ? 'true' : 'false' }}"
                            aria-controls="panel-[modulo_plural]"
                            tabindex="{{ $isMainTab ? '0' : '-1' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                {{-- Icono SVG --}}
                            </svg>
                            <span>[Nombre Tab]</span>
                            <span class="module-tab-badge">{{ $registros->total() }}</span>
                        </button>

                        <button
                            type="button"
                            id="tab-movimientos"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isMainTab ? 'false' : 'true' }}"
                            aria-controls="panel-movimientos"
                            tabindex="{{ $isMainTab ? '-1' : '0' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7" />
                                <path d="M3 4v5h5" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                            <span>Movimientos</span>
                            <span class="module-tab-badge">{{ $movimientos->total() }}</span>
                        </button>
                    </div>

                    {{-- TAB PANELS --}}
                    <div class="module-tabpanels">
                        {{-- PANEL PRINCIPAL --}}
                        <section
                            id="panel-[modulo_plural]"
                            role="tabpanel"
                            aria-labelledby="tab-[modulo_plural]"
                            tabindex="{{ $isMainTab ? '0' : '-1' }}"
                            @if (! $isMainTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                {{-- BARRA DE FILTROS --}}
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('[modulo_plural].index') }}"
                                    role="search"
                                    data-server-filters
                                >
                                    <input type="hidden" name="tab" value="[modulo_plural]">

                                    {{-- Campo de búsqueda --}}
                                    <div class="module-search-wrap">
                                        <svg class="module-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="11" cy="11" r="8" />
                                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                                        </svg>
                                        <input
                                            type="search"
                                            name="search"
                                            class="module-filter-input"
                                            value="{{ $search }}"
                                            placeholder="Buscar por..."
                                            aria-label="Buscar registros"
                                            autocomplete="off"
                                            spellcheck="false"
                                            data-filter-search
                                        >
                                        <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                                    </div>

                                    {{-- Selector 1 --}}
                                    <select name="filtro1" class="module-filter-select" aria-label="Filtrar por [campo]" data-filter-select>
                                        <option value="">Todos los [campo]</option>
                                        @foreach ($opcionesFiltro1 as $opcion)
                                            <option value="{{ $opcion }}" @selected($filtro1 === $opcion)>{{ $opcion }}</option>
                                        @endforeach
                                    </select>

                                    {{-- Selector de año --}}
                                    <select name="anio" class="module-filter-select" aria-label="Filtrar por año" data-filter-select>
                                        <option value="">Todos los años</option>
                                        @foreach ($anios as $anioOpcion)
                                            <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                        @endforeach
                                    </select>

                                    {{-- Meta info --}}
                                    <div class="module-toolbar-meta">
                                        @if ($search !== '' || $filtro1 !== '' || $anio !== '')
                                            <a href="{{ route('[modulo_plural].index', ['tab' => '[modulo_plural]']) }}" class="module-reset-link">Limpiar filtros</a>
                                        @endif
                                        <span role="status">
                                            Mostrando {{ $registros->firstItem() ?? 0 }}–{{ $registros->lastItem() ?? 0 }} de {{ $registros->total() }}
                                        </span>
                                    </div>
                                </form>

                                {{-- TABLA O ESTADO VACÍO --}}
                                @if ($registros->isEmpty())
                                    <div class="module-empty-state">
                                        <p>No se encontraron registros que coincidan con los filtros aplicados.</p>
                                        @if ($search !== '' || $filtro1 !== '' || $anio !== '')
                                            <a href="{{ route('[modulo_plural].index', ['tab' => '[modulo_plural]']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @else
                                            <button
                                                type="button"
                                                class="corp-btn corp-btn--primary"
                                                command="show-modal"
                                                commandfor="modal-crear-[modulo]"
                                                data-open-dialog="modal-crear-[modulo]"
                                            >
                                                Registrar el primer [registro]
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="[modulo]-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Columna 2'; --col-label-3: 'Columna 3'; --col-label-4: 'Columna 4'; --col-label-5: 'Acciones';"
                                        >
                                            <caption id="[modulo]-table-caption" class="visually-hidden">
                                                Listado de [registros]
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">[Columna 1]</th>
                                                    <th scope="col">[Columna 2]</th>
                                                    <th scope="col">[Columna 3]</th>
                                                    <th scope="col">[Columna 4]</th>
                                                    <th scope="col">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($registros as $registro)
                                                    @php
                                                        // Calcular iniciales
                                                        $nombre = $registro->nombre ?? 'Sin nombre';
                                                        $parts = preg_split('/\s+/', trim((string) $nombre)) ?: [];
                                                        $initials = collect($parts)
                                                            ->take(2)
                                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                            ->implode('') ?: 'R';

                                                        // Preparar payload para modales
                                                        $payload = [
                                                            'id' => $registro->id,
                                                            'campo1' => $registro->campo1,
                                                            'campo2' => $registro->campo2,
                                                            'created_at' => optional($registro->created_at)->format('Y-m-d H:i'),
                                                            'initials' => $initials,
                                                            'show_url' => route('[modulo_plural].show', $registro->id),
                                                            'pdf_url' => route('[modulo_plural].imprimir', $registro->id),
                                                        ];
                                                    @endphp

                                                    <tr>
                                                        {{-- Primera columna con avatar --}}
                                                        <th scope="row">
                                                            <div class="table-user-cell">
                                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis" title="{{ $nombre }}">{{ $nombre }}</span>
                                                                    <span class="table-user-email" title="{{ $registro->documento }}">{{ $registro->documento }}</span>
                                                                </div>
                                                            </div>
                                                        </th>

                                                        {{-- Otras columnas --}}
                                                        <td>{{ $registro->campo2 }}</td>
                                                        <td class="table-mono">{{ $formatDate($registro->fecha) }}</td>
                                                        <td>
                                                            <span class="table-pill table-pill--emerald">{{ $registro->estado }}</span>
                                                        </td>

                                                        {{-- Columna de acciones --}}
                                                        <td class="table-actions-cell">
                                                            <div class="table-actions-group">
                                                                {{-- Ver --}}
                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--view"
                                                                    aria-label="Ver [registro]"
                                                                    title="Ver detalle"
                                                                    data-view-[modulo]
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                                        <circle cx="12" cy="12" r="3" />
                                                                    </svg>
                                                                </button>

                                                                {{-- Editar --}}
                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--edit"
                                                                    aria-label="Editar [registro]"
                                                                    title="Editar"
                                                                    data-edit-[modulo]
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M12 20h9" />
                                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                                    </svg>
                                                                </button>

                                                                {{-- Imprimir --}}
                                                                <a
                                                                    href="{{ route('[modulo_plural].imprimir', $registro->id) }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="table-action-btn table-action-btn--print"
                                                                    aria-label="Imprimir PDF"
                                                                    title="Imprimir PDF"
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M6 9V2h12v7" />
                                                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                                        <rect x="6" y="14" width="12" height="8" rx="1" />
                                                                    </svg>
                                                                </a>

                                                                {{-- Eliminar (opcional) --}}
                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--delete"
                                                                    aria-label="Eliminar [registro]"
                                                                    title="Eliminar"
                                                                    data-delete-[modulo]
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M3 6h18" />
                                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    {{-- PAGINACIÓN --}}
                                    <div class="module-pagination-bar">
                                        <span>
                                            Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} registros
                                        </span>

                                        @if ($registros->hasPages())
                                            <nav class="module-pagination-controls" aria-label="Paginación">
                                                {{-- Botón anterior --}}
                                                @if ($registros->onFirstPage())
                                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </span>
                                                @else
                                                    <a href="{{ $registros->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </a>
                                                @endif

                                                {{-- Páginas --}}
                                                @if ($pageStart > 1)
                                                    <a href="{{ $registros->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                                    @if ($pageStart > 2)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                @endif

                                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                                    @if ($page === $currentPage)
                                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                                    @else
                                                        <a href="{{ $registros->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                                    @endif
                                                @endfor

                                                @if ($pageEnd < $lastPage)
                                                    @if ($pageEnd < $lastPage - 1)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                    <a href="{{ $registros->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                                @endif

                                                {{-- Botón siguiente --}}
                                                @if ($registros->hasMorePages())
                                                    <a href="{{ $registros->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                                                    </a>
                                                @else
                                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página siguiente">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                                                    </span>
                                                @endif
                                            </nav>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </section>

                        {{-- PANEL DE MOVIMIENTOS --}}
                        <section
                            id="panel-movimientos"
                            role="tabpanel"
                            aria-labelledby="tab-movimientos"
                            tabindex="{{ $isMainTab ? '-1' : '0' }}"
                            @if ($isMainTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                {{-- Similar estructura a panel principal pero para movimientos --}}
                                {{-- ... --}}
                            </div>
                        </section>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- MODAL: VER DETALLE --}}
    <dialog
        id="modal-ver-[modulo]"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-ver-[modulo]-title"
    >
        <header class="corp-dialog-header">
            <h1 id="modal-ver-[modulo]-title" class="corp-dialog-title">Detalle de [Registro]</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-[modulo]" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>
        <div class="corp-dialog-body">
            <div class="profile-header">
                <div class="profile-avatar" id="view-[modulo]-avatar" aria-hidden="true">R</div>
                <div class="profile-copy">
                    <p id="view-[modulo]-nombre" class="profile-name">—</p>
                    <p id="view-[modulo]-subtitle" class="view-empleado-sub">—</p>
                    <span class="table-pill table-pill--emerald">[Tipo]</span>
                </div>
            </div>
            <div class="profile-sections-grid">
                {{-- Secciones de información --}}
                <article class="profile-group-card">
                    <h3 class="profile-group-title">[Sección]</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>[Campo]</dt>
                            <dd id="view-[modulo]-campo">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>
        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-[modulo]" data-close-dialog>Cerrar</button>
            <a id="view-[modulo]-pdf-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Imprimir PDF</a>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    <x-footer :legacy-styles="false" />

    {{-- JAVASCRIPT --}}
    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-[modulo]');
                let currentViewData = null;

                const parseData = (button) => {
                    try {
                        return JSON.parse(button.dataset.record || '{}');
                    } catch (error) {
                        return {};
                    }
                };

                const openDialog = (dialog) => {
                    if (!dialog) return;
                    dialog.removeAttribute('data-closing');
                    if (!dialog.open) dialog.showModal();
                };

                const setText = (id, value) => {
                    const element = document.getElementById(id);
                    if (!element) return;
                    const hasValue = value !== null && value !== undefined && String(value).trim() !== '';
                    element.textContent = hasValue ? value : '—';
                };

                const formatDate = (value) => {
                    if (!value) return '—';
                    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
                    return match ? `${match[3]}/${match[2]}/${match[1]}` : String(value);
                };

                const fillView = (data) => {
                    setText('view-[modulo]-nombre', data.nombre);
                    // ... más campos
                    
                    const avatar = document.getElementById('view-[modulo]-avatar');
                    if (avatar) avatar.textContent = data.initials || 'R';
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-[modulo]]');
                    if (viewButton) {
                        currentViewData = parseData(viewButton);
                        fillView(currentViewData);
                        openDialog(viewDialog);
                        return;
                    }
                });

                document.querySelectorAll('[data-tab-target]').forEach((button) => {
                    button.addEventListener('click', () => {
                        document.getElementById(button.dataset.tabTarget)?.click();
                    });
                });
            })();
        </script>
    @endpush
</x-app-layout>
```

---

## 🎨 CSS y JavaScript

### Archivos Necesarios (YA EXISTEN):

1. **`public/css/module-crud.css`** - Estilos completos del módulo
2. **`public/css/fix-filters.css`** - Fixes de interactividad para filtros
3. **`public/js/module-crud.js`** - Funciones compartidas (modales, tabs)
4. **`public/js/server-filters.js`** - Manejo automático de filtros

### Importancia del Orden:

```blade
@push('head')
    {{-- 1. PRIMERO: Estilos base --}}
    <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}">
    
    {{-- 2. SEGUNDO: Fixes de filtros --}}
    <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}">
    
    {{-- 3. TERCERO: JavaScript de filtros (con defer) --}}
    <script src="{{ asset('js/server-filters.js') }}" defer></script>
@endpush

@push('scripts')
    {{-- 4. CUARTO: JavaScript de módulo base (con defer) --}}
    <script src="{{ asset('js/module-crud.js') }}" defer></script>
    
    {{-- 5. QUINTO: JavaScript específico del módulo --}}
    <script>
        // Código específico aquí
    </script>
@endpush
```

### ⚠️ IMPORTANTE - Evitar Duplicación:

**NO incluir** manejadores de `data-server-filters` en el script en línea ya que `server-filters.js` lo maneja automáticamente.

**SÍ incluir** en el script en línea:
- Manejadores de modales específicos
- Lógica de relleno de formularios
- Funciones de formateo de datos
- Manejadores de botones específicos

---

## 🛣️ Rutas

### Estructura de Rutas Recomendada:

```php
// En routes/web.php

Route::prefix('[modulo_plural]')->name('[modulo_plural].')->group(function () {
    // Vista principal (con filtros y tabs)
    Route::get('/', [[Modulo]Controller::class, 'index'])->name('index');
    
    // Crear (puede ser modal o vista separada)
    Route::get('/create', [[Modulo]Controller::class, 'create'])->name('create');
    Route::post('/store', [[Modulo]Controller::class, 'store'])->name('store');
    
    // Ver detalle
    Route::get('/{id}', [[Modulo]Controller::class, 'show'])->name('show');
    
    // Editar
    Route::get('/{id}/edit', [[Modulo]Controller::class, 'edit'])->name('edit');
    Route::put('/{id}', [[Modulo]Controller::class, 'update'])->name('update');
    
    // Eliminar (baja lógica recomendada)
    Route::delete('/{id}', [[Modulo]Controller::class, 'destroy'])->name('destroy');
    
    // PDF
    Route::get('/{id}/imprimir', [[Modulo]Controller::class, 'generarPDF'])->name('imprimir');
});
```

---

## 🗄️ Modelos y Migraciones

### Modelo Principal:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class [Modulo] extends Model
{
    protected $table = '[modulo_plural]';

    protected $fillable = [
        'campo1',
        'campo2',
        'empleado_id',
        // ... otros campos
    ];

    protected $casts = [
        'fecha_campo' => 'date',
        'activo' => 'boolean',
    ];

    // Relaciones
    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento[Modulo]::class, '[modulo]_id');
    }
}
```

### Modelo de Movimientos (Auditoría):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimiento[Modulo] extends Model
{
    protected $table = 'movimiento_[modulo_plural]';

    protected $fillable = [
        '[modulo]_id',
        'codigo_registro',
        'usuario_id',
        'accion',
        'fecha_hora',
    ];

    protected $casts = [
        'fecha_hora' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function registro()
    {
        return $this->belongsTo([Modulo]::class, '[modulo]_id');
    }
}
```

### Migración Principal:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('[modulo_plural]', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->nullable()->constrained('empleados')->onDelete('set null');
            $table->string('campo1');
            $table->string('campo2')->nullable();
            $table->date('fecha_campo');
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            
            // Índices
            $table->index('fecha_campo');
            $table->index('empleado_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('[modulo_plural]');
    }
};
```

### Migración de Movimientos:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimiento_[modulo_plural]', function (Blueprint $table) {
            $table->id();
            $table->foreignId('[modulo]_id')->constrained('[modulo_plural]')->onDelete('cascade');
            $table->string('codigo_registro');
            $table->foreignId('usuario_id')->constrained('users')->onDelete('cascade');
            $table->string('accion'); // Creación, Actualización, Eliminación
            $table->dateTime('fecha_hora');
            $table->timestamps();
            
            // Índices
            $table->index('[modulo]_id');
            $table->index('usuario_id');
            $table->index('fecha_hora');
            $table->index('accion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_[modulo_plural]');
    }
};
```

---

## ✅ Checklist de Implementación

### Fase 1: Preparación
- [ ] Crear migraciones (tabla principal + movimientos)
- [ ] Ejecutar migraciones: `php artisan migrate`
- [ ] Crear modelos (principal + movimientos)
- [ ] Configurar relaciones en modelos

### Fase 2: Controlador
- [ ] Crear controlador con `php artisan make:controller [Modulo]Controller`
- [ ] Implementar método `index()` con filtros y tabs
- [ ] Implementar método `store()` con registro de movimientos
- [ ] Implementar método `update()` con registro de movimientos
- [ ] Implementar método `destroy()` con registro de movimientos
- [ ] Implementar método `generarPDF()` si aplica

### Fase 3: Rutas
- [ ] Agregar grupo de rutas en `routes/web.php`
- [ ] Verificar nombres de rutas con `php artisan route:list`

### Fase 4: Vista Principal
- [ ] Crear archivo `resources/views/[modulo_plural]/index.blade.php`
- [ ] Copiar estructura base de este patrón
- [ ] Agregar los 3 archivos en `@push('head')`:
  - [ ] `module-crud.css`
  - [ ] `fix-filters.css`
  - [ ] `server-filters.js`
- [ ] Implementar Hero Section con título y botones
- [ ] Implementar tarjetas de estadísticas (mínimo 4)
- [ ] Implementar tabs (principal + movimientos)
- [ ] Implementar barra de filtros con:
  - [ ] Campo de búsqueda
  - [ ] Mínimo 2 selectores
  - [ ] Botón de limpiar filtros
- [ ] Implementar tabla con columnas apropiadas
- [ ] Implementar botones de acción como iconos:
  - [ ] Ver (ojo)
  - [ ] Editar (lápiz)
  - [ ] Imprimir (impresora)
  - [ ] Eliminar (papelera) - opcional
- [ ] Implementar paginación
- [ ] Implementar modal de visualización
- [ ] Implementar JavaScript en línea para modales

### Fase 5: Sidebar
- [ ] Agregar enlace en `resources/views/components/sidebar.blade.php`
- [ ] Usar formato de enlace directo (no desplegable) si es simple
- [ ] Configurar permisos con variable `$can[Modulo]`

### Fase 6: Testing y Limpieza
- [ ] Limpiar cache: `php artisan view:clear`
- [ ] Limpiar cache: `php artisan cache:clear`
- [ ] Verificar que NO haya código duplicado de filtros en JavaScript
- [ ] Probar búsqueda con debouncing
- [ ] Probar todos los filtros
- [ ] Probar modales (ver, editar)
- [ ] Probar paginación
- [ ] Probar cambio entre tabs
- [ ] Probar generación de PDF
- [ ] Verificar responsive en móvil

### Fase 7: Optimización
- [ ] Verificar queries N+1 con `->with()`
- [ ] Agregar índices en migraciones si es necesario
- [ ] Optimizar paginación (12 registros por página)
- [ ] Validar accesibilidad (ARIA labels, roles)

---

## 🎨 Colores y Clases Disponibles

### Pills (Badges):
- `table-pill--emerald` - Verde (éxito, activo)
- `table-pill--amber` - Ámbar (advertencia, pendiente)
- `table-pill--rose` - Rosa (error, eliminado)
- `table-pill--sky` - Azul cielo (info, proceso)
- `table-pill--slate` - Gris (desactivado, neutro)
- `table-pill--teal` - Azul verdoso (especial)

### Iconos de Estadísticas:
- `module-stat-icon--emerald` - Verde
- `module-stat-icon--amber` - Ámbar
- `module-stat-icon--rose` - Rosa
- `module-stat-icon--sky` - Azul cielo
- `module-stat-icon--teal` - Azul verdoso

### Botones de Acción:
- `table-action-btn--view` - Ver (azul)
- `table-action-btn--edit` - Editar (gris)
- `table-action-btn--print` - Imprimir (gris)
- `table-action-btn--delete` - Eliminar (rojo)

---

## 🚫 Errores Comunes a Evitar

1. **NO duplicar código de filtros** en JavaScript en línea
2. **NO olvidar** agregar `fix-filters.css` y `server-filters.js`
3. **NO olvidar** limpiar cache después de cambios
4. **NO usar** `->get()` sin paginación en listados grandes
5. **NO olvidar** registrar movimientos en `store()`, `update()`, `destroy()`
6. **NO usar** rutas directas, siempre usar `route('[nombre]')`
7. **NO olvidar** el atributo `data-record='@json($payload)'` en botones
8. **NO olvidar** inicializar `$editRecord = null` en variables PHP
9. **NO usar** modales sin el atributo `data-open-dialog`
10. **NO olvidar** el `defer` en scripts

---

## 📚 Recursos Adicionales

### Iconos SVG (Lucide):
- Sitio: https://lucide.dev/
- Usar `stroke-width="2"` para consistencia
- Tamaño recomendado: `viewBox="0 0 24 24"`

### Convenciones de Nombres:
- Controlador: `[Modulo]Controller`
- Modelo: `[Modulo]` (singular)
- Tabla: `[modulo_plural]` (plural, snake_case)
- Rutas: `[modulo_plural].*` (plural, snake_case)
- Vistas: `[modulo_plural]/` (plural, snake_case)
- Variables: `$registros`, `$movimientos` (plural)
- Variable individual: `$registro`, `$movimiento` (singular)

### Convenciones de Datos:
- Fechas: `YYYY-MM-DD` en base de datos, `dd/mm/YYYY` en frontend
- Timestamps: `YYYY-MM-DD HH:mm:ss` en BD, `dd/mm/YYYY HH:mm` en frontend
- Booleanos: `true`/`false` en código, `1`/`0` en BD
- Estados: usar números enteros con constantes o match expressions

---

**Versión:** 1.0
**Última Actualización:** Diciembre 2024
**Autor:** Sistema de Revisión de Desempeño - Palmas Oleaginosas Bucarelia S.A.S.
