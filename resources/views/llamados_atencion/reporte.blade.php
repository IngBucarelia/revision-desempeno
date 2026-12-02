<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal">
        <x-sidebar />

        <div class="modulo-container">

    {{-- HEADER --}}
    <div class="modulo-header">

        <div>
            <h2 class="modulo-title">
                Reporte de Llamados de Atención
            </h2>

            <p class="modulo-subtitle">
                Gestión y generación de reportes de llamados registrados.
            </p>
        </div>

    </div>

    {{-- FILTROS --}}
    <div class="filtro-card">

        <form method="GET"
              action="{{ route('llamados.reporte') }}">

            <div class="row g-4">

                <div class="col-md-3">

                    <label class="label-filtro">
                        Fecha inicio
                    </label>

                    <input type="date"
                           name="fecha_inicio"
                           class="form-control input-dark"
                           value="{{ request('fecha_inicio') }}">

                </div>

                <div class="col-md-3">

                    <label class="label-filtro">
                        Fecha fin
                    </label>

                    <input type="date"
                           name="fecha_fin"
                           class="form-control input-dark"
                           value="{{ request('fecha_fin') }}">

                </div>

                <div class="col-md-3">

                    <label class="label-filtro">
                        Firmo Recibido
                    </label>

                    <select name="firma_notificacion"
                            class="form-control input-dark">

                        <option value="">Todos</option>

                        <option value="no"
                            {{ request('firma_notificacion') == 'no' ? 'selected' : '' }}>
                            Pendiente
                        </option>

                        <option value="si"
                            {{ request('firma_notificacion') == 'si' ? 'selected' : '' }}>
                            Firmado
                        </option>

                    </select>

                </div>

                <div class="col-md-3 d-flex align-items-end">

                    <button class="btn-buscar w-100">

                        🔍 Buscar Reporte

                    </button>

                </div>

            </div>

        </form>

    </div>

    {{-- TABLA --}}
    @if(isset($registros) && $registros->count() > 0)

    <form action="{{ route('llamados.reporte_pdf') }}"
          method="POST"
          target="_blank">

        @csrf

        <div class="tabla-card">

            <div class="tabla-header">

                <div>
                    <h4>
                        Resultados encontrados
                    </h4>

                    <span>
                        Seleccione los registros para generar PDF
                    </span>
                </div>

               

            </div>

            <div class="table-responsive">

                <table class="table tabla-empresarial align-middle" style="width: 100%;">

                    <thead>

                        <tr>

                            <th width="60">
                                <input type="checkbox" id="checkAll">
                            </th>

                            <th>Código</th>
                            <th>Documento</th>
                            <th>Trabajador</th>
                            <th>Fecha Notificación</th>
                            <th>Asunto</th>
                            <th>Estado</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach($registros as $registro)

                        <tr>

                            <td>
                                <input type="checkbox"
                                       name="ids[]"
                                       value="{{ $registro->id }}">
                            </td>

                            <td class="fw-bold text-black" style="color:black;">
                                {{ $registro->codigo }}
                            </td>

                            <td style="color:black;">
                                {{ $registro->documento }}
                            </td>

                            <td class="trabajador-cell">
                                {{ $registro->trabajador }}
                            </td>

                            <td style="color:black;">
                                {{ $registro->fecha_notificacion }}
                            </td>

                            <td class="asunto-cell">
                                {{ Str::limit($registro->asunto, 45) }}
                            </td>

                            <td style="color:black;">

                                {{$registro->firma_notificacion}}

                            </td>

                        </tr> 

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

        {{-- FOOTER --}}
        <div class="footer-tabla">

            <div>
                {{ $registros->appends(request()->query())->links() }}
            </div>

            <button class="btn-pdf-bottom">

                📄 Generar PDF Seleccionados

            </button>

        </div>

    </form>

    @else

    <div class="empty-state">

        <div class="empty-icon">
            📭
        </div>

        <h4>
            No se encontraron resultados
        </h4>

        <p>
            No existen llamados de atención con los filtros seleccionados.
        </p>

    </div>

    @endif

</div>

<style>

/* =========================================
   CONTENEDOR GENERAL
========================================= */

.modulo-container{

    width:100%;

    padding:25px;

    border-radius:24px;

   

    border:
    1px solid rgba(88,255,88,0.06);

    box-shadow:
    0 10px 35px rgba(0,0,0,0.35);

    backdrop-filter:blur(8px);

    margin-bottom:40px;
}

/* =========================================
   HEADER
========================================= */

.modulo-header{

    margin-bottom:28px;
}

.modulo-title{

    color:#ffffff;

    font-size:30px;

    font-weight:800;

    margin-bottom:6px;
}

.modulo-subtitle{

    color:#9db49d;

    font-size:14px;

    margin:0;
}

/* =========================================
   CARD FILTROS
========================================= */

.filtro-card{

    padding:25px;

    border-radius:20px;

    background:
    linear-gradient(
        180deg,
        rgba(18,36,18,0.96),
        rgba(11,22,11,0.96)
    );

    border:
    1px solid rgba(255,255,255,0.04);

    margin-bottom:30px;
}

.label-filtro{

    color:#d5e7d5;

    font-weight:600;

    margin-bottom:8px;

    display:block;
}

.input-dark{

    height:48px;

    border-radius:14px !important;

    border:
    1px solid rgba(255,255,255,0.08) !important;

    background:
    rgba(255,255,255,0.04) !important;

    color:white !important;
}

.input-dark:focus{

    box-shadow:none !important;

    border-color:#3d8b3d !important;
}

.input-dark option{

    background:#132013;
}

/* =========================================
   BOTON BUSCAR
========================================= */

.btn-buscar{

    height:48px;

    border:none;

    border-radius:14px;

    color:white;

    font-weight:700;

    background:
    linear-gradient(
        135deg,
        #2d6a2d,
        #173d17
    );

    transition:.3s;
}

.btn-buscar:hover{

    transform:translateY(-2px);

    box-shadow:
    0 8px 18px rgba(0,0,0,0.30);
}

/* =========================================
   TABLA
========================================= */

.tabla-card{

    border-radius:22px;
    column-rule-color: black !important;
    overflow:hidden;

    background:
    rgba(0,0,0,0.15);

    border:
    1px solid rgba(255,255,255,0.05);
}

.tabla-header{

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:22px;

    border-bottom:
    1px solid rgba(255,255,255,0.05);

    background:
    linear-gradient(
        90deg,
        #163116,
        #102210
    );
}

.tabla-header h4{

    color:black;

    margin:0;

    font-size:20px;
}

.tabla-header span{

    color:#9eb89e;

    font-size:13px;
}

.tabla-empresarial{

    margin:0 !important;

    color:#f5f5f5;
}

.tabla-empresarial thead{

    background:
    linear-gradient(
        90deg,
        #1d421d,
        #163216
    );
}

.tabla-empresarial thead th{

    color:black;

    font-size:14px;

    font-weight:700;

    border:none !important;

    padding:18px;
}

.tabla-empresarial tbody tr{

    transition:.2s;
}

.tabla-empresarial tbody tr:hover{

    background:
    rgba(255,255,255,0.03);
}

.tabla-empresarial tbody td{

    padding:16px;

    border-color:
    rgba(255,255,255,0.04);

    vertical-align:middle;
}

.trabajador-cell{

    color:black;

    font-weight:600;
}

.asunto-cell{

    color:black;

    font-size:13px;
}

/* =========================================
   BADGES
========================================= */

.badge-estado{

    padding:8px 14px;

    border-radius:30px;

    font-size:12px;

    font-weight:700;
}

.badge-estado.success{

    background:
    rgba(46,125,50,0.22);

    color:#7dff84;
}

.badge-estado.warning{

    background:
    rgba(255,193,7,0.18);

    color:#ffd76f;
}

/* =========================================
   BOTONES PDF
========================================= */

.btn-pdf-top,
.btn-pdf-bottom{

    height:48px;

    padding:0 24px;

    border:none;

    border-radius:14px;

    color:white;

    font-weight:700;

    background:
    linear-gradient(
        135deg,
        #a52d2d,
        #661616
    );

    transition:.3s;
}

.btn-pdf-top:hover,
.btn-pdf-bottom:hover{

    transform:translateY(-2px);

    box-shadow:
    0 8px 18px rgba(0,0,0,0.35);
}

/* =========================================
   FOOTER
========================================= */

.footer-tabla{

    margin-top:25px;

    display:flex;

    justify-content:space-between;

    align-items:center;

    gap:20px;

    flex-wrap:wrap;
}

/* =========================================
   EMPTY
========================================= */

.empty-state{

    text-align:center;

    padding:60px 20px;

    border-radius:22px;

    background:
    rgba(0,0,0,0.18);
}

.empty-icon{

    font-size:60px;

    margin-bottom:12px;
}

.empty-state h4{

    color:white;
}

.empty-state p{

    color:#9eb89e;
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:768px){

    .footer-tabla,
    .tabla-header{

        flex-direction:column;

        align-items:stretch;
    }

    .btn-pdf-top,
    .btn-pdf-bottom{

        width:100%;
    }

}

</style>
    </div>

    <script>
        // Script para seleccionar/deseleccionar todos
        document.getElementById('checkAll').addEventListener('change', function() {
            document.querySelectorAll('input[name="ids[]"]').forEach(c => {
                c.checked = this.checked;
            });
        });
    </script>

    <x-footer />
</x-app-layout>