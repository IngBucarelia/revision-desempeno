<x-app-layout>

    <x-appbar />

    <div class="d-flex">

        {{-- SIDEBAR --}}
        <x-sidebar />

        {{-- CONTENIDO --}}
        <div class="contenido-principal flex-grow-1">

            {{-- HEADER --}}
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3" style="background-color: #f7f5f500;">

                <h2 class="titulo-principal">
                    Control de Estados de Gestación (Familiares)
                </h2>

                <a href="{{ route('gestacion.create') }}"
                   class="btn btn-success btn-nuevo">
                    + Nuevo Registro
                </a>

            </div>

            {{-- BUSCADOR --}}
            <div class="card buscador-card mb-4">

                <div class="card-body">

                    <form action="{{ route('gestacion.index') }}"
                          method="GET"
                          class="row g-3 align-items-center">

                        <div class="col-md-5">
                            <input
                                type="text"
                                name="cedula"
                                class="form-control buscador-input"
                                placeholder="Buscar por cédula del trabajador..."
                                value="{{ request('cedula') }}">
                        </div>

                        <div class="col-md-2">
                            <button type="submit"
                                    class="btn btn-dark w-100">
                                🔍 Buscar
                            </button>
                        </div>

                    </form>

                </div>

            </div>

            {{-- TABLA --}}
            <div class="card shadow border-0 tabla-card">

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="tabla-header">
                            <tr>
                                <th>Cédula Trab.</th>
                                <th>Nombre Trabajador</th>
                                <th>Nombre de Esposa</th>
                                <th>Fecha Soporte</th>
                                <th>Estado/Caso</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($registros as $reg)

                            <tr style="{{ !$reg->activo ? 'opacity:0.6;background:#f8f9fa;' : '' }}">

                                <td class="fw-bold">
                                    {{ $reg->cedula }}
                                </td>

                                <td>
                                    {{ $reg->nombre_trabajador }}
                                </td>

                                <td class="text-primary fw-semibold">
                                    {{ $reg->nombre_esposa }}
                                </td>

                                <td>
                                    {{ $reg->fecha_documento ?? 'No registrada' }}
                                </td>

                                <td>

                                    @php
                                        $badgeColor = match($reg->caso) {
                                            'NACIO' => 'success',
                                            'FALLECIMIENTO DEL BEBE' => 'danger',
                                            default => 'info',
                                        };
                                    @endphp

                                    <span class="badge bg-{{ $badgeColor }}">
                                        {{ $reg->caso ?? $reg->estado }}
                                    </span>

                                </td>

                                <td class="text-center">

                                    <div class="btn-group">

                                        <a href="{{ route('gestacion.edit', $reg->id) }}"
                                           class="btn btn-sm btn-warning">
                                            ✏️
                                        </a>

                                        @if($reg->activo)

                                            <form action="{{ route('gestacion.inhabilitar', $reg->id) }}"
                                                  method="POST"
                                                  class="d-inline">

                                                @csrf

                                                <button type="submit"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('¿Inhabilitar este registro?')">

                                                    🚫

                                                </button>

                                            </form>

                                        @else

                                            <span class="badge bg-secondary ms-1">
                                                Archivado
                                            </span>

                                        @endif

                                    </div>

                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="6"
                                    class="text-center py-4 text-muted">

                                    No hay registros de gestación encontrados.

                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

            {{-- PAGINACIÓN --}}
            <div class="mt-4">
                {{ $registros->links() }}
            </div>

        </div>

    </div>
<style>
    .contenido-principal{

    padding:25px;

    min-height:100vh;

    background:transparent;

    overflow-x:auto;
}

/* =========================================
   PANEL INTERNO EMPRESARIAL
========================================= */

.contenido-principal::before{

    content:"";

    position:fixed;

    top:75px; /* altura appbar */

    left:290px; /* ancho sidebar */

    right:0;

    bottom:0;

    background:
    linear-gradient(
        180deg,
        rgba(10,20,10,0.82),
        rgba(15,28,15,0.88)
    );

    z-index:-1;

    backdrop-filter:blur(2px);
}

/* =========================================
   TITULOS
========================================= */

.titulo-principal{

    color:#f4f4f4;

    font-size:28px;

    font-weight:800;

    letter-spacing:.4px;

    margin:0;

    text-shadow:
    0 2px 6px rgba(0,0,0,0.45);
}

/* =========================================
   CARDS
========================================= */

.card{

    background:
    linear-gradient(
        180deg,
        rgba(20,32,20,0.96),
        rgba(12,20,12,0.96)
    ) !important;

    border:
    1px solid rgba(90,255,90,0.08) !important;

    border-radius:18px !important;

    box-shadow:
    0 8px 24px rgba(0,0,0,0.35);

    overflow:hidden;
}

/* =========================================
   INPUTS
========================================= */

.form-control{

    background:#101810 !important;

    border:
    1px solid #284228 !important;

    color:#f4f4f4 !important;

    border-radius:12px !important;

    min-height:48px;
}

.form-control::placeholder{

    color:#91a791 !important;
}

.form-control:focus{

    box-shadow:
    0 0 0 0.2rem rgba(70,180,70,0.15) !important;

    border-color:#3d7f3d !important;
}

/* =========================================
   TABLAS
========================================= */

.table{

    color:black !important;

    margin:0;
}

.table thead{

    background:
    linear-gradient(
        90deg,
        #183218,
        #102210
    );
}

.table thead th{

    color:#dfffdc !important;

    border:none !important;

    font-weight:700;

    padding:18px 14px;
}

.table tbody tr{

    background:
    rgba(255,255,255,0.015);

    transition:.25s;
}

.table tbody tr:hover{

    background:
    rgba(70,180,70,0.08);
}

.table td{

    border-color:
    rgba(255,255,255,0.04) !important;

    padding:16px 14px;
}

/* =========================================
   BOTONES
========================================= */

.btn-success{

    background:
    linear-gradient(
        135deg,
        #2c7a2c,
        #1a521a
    ) !important;

    border:none !important;

    border-radius:12px !important;

    font-weight:700;

    padding:11px 18px;
}

.btn-success:hover{

    transform:translateY(-1px);

    opacity:.95;
}

/* =========================================
   PAGINACION
========================================= */

.pagination .page-link{

    background:#132013 !important;

    border:
    1px solid #284228 !important;

    color:#d7ffd7 !important;
}

.pagination .active .page-link{

    background:#2d6d2d !important;

    border-color:#2d6d2d !important;
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:991px){

    .contenido-principal::before{

        left:0;
    }

}
</style>
</x-app-layout>