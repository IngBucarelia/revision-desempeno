<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal">
        <x-sidebar />

        <div class="reporte-wrapper">

    {{-- HEADER --}}
    <div class="reporte-header">

        <div>

            <h1 class="titulo-reporte">
                Reporte de Faltas Disciplinarias
            </h1>

            <p class="subtitulo-reporte">
                Consulta y generación de reportes disciplinarios.
            </p>

        </div>

    </div>

    {{-- FILTROS --}}
    <form method="GET"
          action="{{ route('faltas.reporte') }}"
          class="card-empresarial">

        <div class="filtros-grid">

            <div class="campo-formulario">

                <label>
                    Fecha inicio
                </label>

                <input
                    type="date"
                    name="fecha_inicio"
                    class="input-empresarial"
                    value="{{ request('fecha_inicio') }}"
                >

            </div>

            <div class="campo-formulario">

                <label>
                    Fecha fin
                </label>

                <input
                    type="date"
                    name="fecha_fin"
                    class="input-empresarial"
                    value="{{ request('fecha_fin') }}"
                >

            </div>

            <div class="campo-formulario">

                <label>
                    Estado
                </label>

                <select
                    name="estado"
                    class="input-empresarial">

                    <option value="">
                        Todos
                    </option>

                    <option value="activo"
                        {{ request('estado') == 'activo' ? 'selected' : '' }}>

                        Activa

                    </option>

                    <option value="cerrado"
                        {{ request('estado') == 'cerrado' ? 'selected' : '' }}>

                        Cerrada

                    </option>

                </select>

            </div>

            <div class="campo-boton">

                <button class="btn-buscar">

                    🔍 Buscar

                </button>

            </div>

        </div>

    </form>

    {{-- TABLA --}}
    @if(isset($registros) && $registros->count() > 0)

    <form action="{{ route('faltas.reporte_pdf') }}"
          method="POST"
          target="_blank">

        @csrf

        <div class="tabla-card">

            <div class="tabla-header">

                <h3>
                    Resultados encontrados
                </h3>

                <button class="btn-pdf">

                    📄 Generar PDF

                </button>

            </div>

            <div class="table-responsive">

                <table class="tabla-empresarial">

                    <thead>

                        <tr>

                            <th>

                                <input type="checkbox" id="checkAll">

                            </th>

                            <th>Código</th>
                            <th>Documento</th>
                            <th>Trabajador</th>
                            <th>Fecha Reporte</th>
                            <th>Fecha Falta</th>
                            <th>Tipo de Falta</th>
                            <th>Estado</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach($registros as $registro)

                        <tr>

                            <td>

                                <input
                                    type="checkbox"
                                    name="ids[]"
                                    value="{{ $registro->id }}">

                            </td>

                            <td class="fw-bold">
                                {{ $registro->codigo }}
                            </td>

                            <td>
                                {{ $registro->numero_documento_trabajador }}
                            </td>

                            <td>
                                {{ $registro->nombre_trabajador }}
                            </td>

                            <td>
                                {{ $registro->fecha_reporte }}
                            </td>

                            <td>
                                {{ $registro->fecha_falta }}
                            </td>

                            <td>
                                {{ $registro->tipo_falta }}
                            </td>

                            <td>

                                <span class="badge-estado">

                                    {{ $registro->estado }}

                                </span>

                            </td>

                        </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

        {{-- PAGINACION --}}
        <div class="contenedor-paginacion">

            {{ $registros->appends(request()->query())->links() }}

        </div>

    </form>

    @else

    <div class="alerta-vacia">

        No se encontraron registros coincidentes.

    </div>

    @endif

</div>
    </div>

    <script>
        // Script para seleccionar/deseleccionar todos los checkboxes
        document.getElementById('checkAll').addEventListener('change', function() {
            document.querySelectorAll('input[name="ids[]"]').forEach(c => {
                c.checked = this.checked;
            });
        });
    </script>

    <x-footer />

    <style>
        /* =========================================
   WRAPPER
========================================= */

.reporte-wrapper{

    padding:30px;

    width:100%;
}

/* =========================================
   HEADER
========================================= */

.reporte-header{

    margin-bottom:25px;
}

.titulo-reporte{

    color:white;

    font-size:34px;

    font-weight:800;

    margin-bottom:8px;

    text-shadow:
    0 2px 6px rgba(0,0,0,0.45);
}

.subtitulo-reporte{

    color:#b4c3b4;

    font-size:15px;
}

/* =========================================
   CARD
========================================= */

.card-empresarial{

    background:
    linear-gradient(
        180deg,
        rgba(14,25,14,0.95),
        rgba(8,18,8,0.95)
    );

    border:
    1px solid rgba(255,255,255,0.06);

    border-radius:24px;

    padding:28px;

    margin-bottom:25px;

    box-shadow:
    0 10px 30px rgba(0,0,0,0.35);

    backdrop-filter:blur(8px);
}

/* =========================================
   GRID FILTROS
========================================= */

.filtros-grid{

    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(220px,1fr));

    gap:20px;

    align-items:end;
}

/* =========================================
   CAMPOS
========================================= */

.campo-formulario{

    display:flex;

    flex-direction:column;
}

.campo-formulario label{

    color:#d9e5d9;

    margin-bottom:10px;

    font-weight:600;

    font-size:14px;
}

/* =========================================
   INPUTS
========================================= */

.input-empresarial{

    height:52px;

    border-radius:14px;

    border:
    1px solid rgba(255,255,255,0.08);

    background:
    rgba(255,255,255,0.04);

    color:white;

    padding:0 16px;

    outline:none;

    transition:.3s;
}

.input-empresarial:focus{

    border-color:
    rgba(85,255,85,0.35);

    box-shadow:
    0 0 0 4px rgba(85,255,85,0.08);
}

/* =========================================
   BOTON BUSCAR
========================================= */

.btn-buscar{

    width:100%;

    height:52px;

    border:none;

    border-radius:14px;

    font-weight:700;

    color:white;

    background:
    linear-gradient(
        135deg,
        #1d5f96,
        #174972
    );

    transition:.3s;
}

.btn-buscar:hover{

    transform:
    translateY(-2px);

    box-shadow:
    0 10px 20px rgba(0,0,0,0.30);
}

/* =========================================
   TABLA CARD
========================================= */

.tabla-card{

    background:
    linear-gradient(
        180deg,
        rgba(10,18,10,0.96),
        rgba(6,12,6,0.96)
    );

    border-radius:24px;

    overflow:hidden;

    border:
    1px solid rgba(255,255,255,0.06);

    box-shadow:
    0 12px 30px rgba(0,0,0,0.35);
}

/* =========================================
   TABLA HEADER
========================================= */

.tabla-header{

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:22px 25px;

    border-bottom:
    1px solid rgba(255,255,255,0.05);
}

.tabla-header h3{

    color:white;

    margin:0;

    font-size:20px;

    font-weight:700;
}

/* =========================================
   TABLA
========================================= */

.tabla-empresarial{

    width:100%;

    border-collapse:collapse;

    color:white;
}

.tabla-empresarial thead{

    background:
    linear-gradient(
        90deg,
        #173617,
        #102610
    );
}

.tabla-empresarial th{

    padding:18px;

    font-size:14px;

    font-weight:700;
}

.tabla-empresarial td{

    padding:18px;

    border-top:
    1px solid rgba(255,255,255,0.04);
}

.tabla-empresarial tbody tr{

    transition:.25s;
}

.tabla-empresarial tbody tr:hover{

    background:
    rgba(255,255,255,0.03);
}

/* =========================================
   BADGES
========================================= */

.badge-estado{

    padding:8px 14px;

    border-radius:30px;

    font-size:12px;

    font-weight:700;

    background:
    linear-gradient(
        135deg,
        #1f6b35,
        #174f29
    );
}

/* =========================================
   BOTON PDF
========================================= */

.btn-pdf{

    border:none;

    padding:12px 22px;

    border-radius:14px;

    color:white;

    font-weight:700;

    background:
    linear-gradient(
        135deg,
        #912626,
        #631919
    );

    transition:.3s;
}

.btn-pdf:hover{

    transform:
    translateY(-2px);
}

/* =========================================
   ALERTA VACIA
========================================= */

.alerta-vacia{

    padding:30px;

    border-radius:20px;

    text-align:center;

    color:#d8e6d8;

    background:
    rgba(255,255,255,0.05);

    border:
    1px solid rgba(255,255,255,0.06);
}

/* =========================================
   PAGINACION
========================================= */

.contenedor-paginacion{

    margin-top:25px;
}
    </style>
</x-app-layout>