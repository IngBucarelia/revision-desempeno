<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <style>
        /* --- ACORDEÓN NATIVO PERSONALIZADO (SIN DEPENDER DE BOOTSTRAP) --- */
        .custom-accordion {
            width: 100%;
        }
        .custom-accordion-item {
            border: none !important;
            background: transparent !important;
            margin-bottom: 15px;
            width: 100%;
        }
        .custom-accordion-header {
            margin: 0;
            padding: 0;
        }
        .custom-accordion-btn {
            width: 100%;
            height: 60px;
            background-color: #218838 !important;
            color: white !important;
            border: none;
            border-radius: 5px;
            text-align: left;
            padding: 0 20px;
            font-size: 16px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: background-color 0.3s ease, border-radius 0.3s ease;
        }
        /* Estado cuando está abierto */
        .custom-accordion-btn.active {
            border-bottom-left-radius: 0px;
            border-bottom-right-radius: 0px;
            background-color: #1e7e34 !important;
        }
        
        /* Contenedor colapsable con animación suave de Javascript/CSS */
        .custom-accordion-collapse {
            width: 100%;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s ease-out;
            background-color: white;
        }
        /* Clase para mostrar el contenido */
        .custom-accordion-collapse.show {
            max-height: 2000px; /* Un valor lo suficientemente alto para tus tablas */
            transition: max-height 0.5s ease-in;
        }
    </style>

    <div class="contenedor-principal d-flex" style="width:80%">
        <x-sidebar /> 

        <div class="container mt-4 d-flex flex-column align-items-center" style="margin-bottom: 150px; width: 70%;">
            <div class="contenido w-100">    
                
                <h2 class="text-center mb-4" style="letter-spacing:1px;">
                    REVISIÓN DE DESEMPEÑO<br>
                    <small style="font-size:15px; font-weight:normal;">
                        Validación y Aprobación por Gerencia
                    </small>
                </h2>
                
                <div class="mb-4 text-start w-100">
                    <button class="btn btn-warning btn-sm" onclick="window.location='{{ url()->previous() }}'" style="background:#ab4d1a; color:white; border:none;">
                        <i class="fas fa-edit"></i> Cancelar
                    </button>
                </div>

                <div class="custom-accordion" id="accordionGerenciaCompleto">

                    {{-- SECCIÓN 1: INFORMACIÓN GENERAL (Empieza Abierta) --}}
                    <div class="custom-accordion-item">
                        <h2 class="custom-accordion-header">
                            <button class="custom-accordion-btn active" type="button" onclick="toggleCustomAccordion(this, 'collapseOne')">
                                <span><i class="bi bi-person-lines-fill me-2"></i> 1. Información General</span>
                            </button>
                        </h2>
                        <div id="collapseOne" class="custom-accordion-collapse show">
                            <div class="table-responsive bg-white">
                                <table class="table table-bordered table-striped text-center mx-auto mb-0">
                                    <tbody>
                                        <tr>
                                            <td><strong>Fecha Solicitud</strong></td>
                                            <td>{{ $revision->fecha_solicitud }}</td>
                                            <td><strong>Cédula</strong></td>
                                            <td>{{ $revision->cedula }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Nombre Trabajador</strong></td>
                                            <td>{{ $revision->nombre_trabajador }}</td>
                                            <td><strong>Cargo</strong></td>
                                            <td>{{ $revision->cargo }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Fecha Ingreso</strong></td>
                                            <td>{{ $revision->fecha_ingreso }}</td>
                                            <td><strong>Prórrogas</strong></td>
                                            <td>{{ $revision->prorrogas }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Fecha Vencimiento</strong></td>
                                            <td>{{ $revision->fecha_vencimiento }}</td>
                                            <td><strong>Estado Actual</strong></td>
                                            <td class="fw-bold text-success">{{ $revision->etapaEtiqueta() }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 2: GESTIÓN HUMANA --}}
                    <div class="custom-accordion-item">
                        <h2 class="custom-accordion-header">
                            <button class="custom-accordion-btn" type="button" onclick="toggleCustomAccordion(this, 'collapseTwo')">
                                <span><i class="bi bi-people-fill me-2"></i> 2. Evaluación de Gestión Humana</span>
                            </button>
                        </h2>
                        <div id="collapseTwo" class="custom-accordion-collapse">
                            <div class="table-responsive bg-white">
                                <table class="table table-bordered table-striped text-center mx-auto mb-0">
                                    <tbody>
                                        <tr>
                                            <td width="25%"><strong>Faltas Disciplinarias</strong></td>
                                            <td width="25%">
                                                <input style="border: none; background-color:transparent" type="text" name="faltas_disciplinarias" class="form-control d-inline-block w-auto text-center" readonly>
                                                <a id="verFaltasBtn" href="#" target="_blank" class="btn btn-info btn-sm ms-2" style="display: none;">👁️ Ver</a>
                                            </td>
                                            <td width="25%"><strong>Llamados de Atención</strong></td>
                                            <td width="25%">
                                                <input style="border: none; background-color:transparent" type="text" name="llamados_atencion" class="form-control d-inline-block w-auto text-center" readonly>
                                                <a id="verLlamadosBtn" href="#" target="_blank" class="btn btn-info btn-sm ms-2" style="display: none;">👁️ Ver</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Sanciones</strong></td>
                                            <td>
                                                <input style="border: none; background-color:transparent" type="text" name="sanciones" class="form-control d-inline-block w-auto text-center" readonly>
                                                <a id="verSancionesBtn" href="#" target="_blank" class="btn btn-info btn-sm" style="display: none;">👁️ Ver</a>
                                            </td>
                                            <td><strong>Inasistencias</strong></td>
                                            <td>
                                                <input style="border: none; background-color:transparent" type="text" name="inasistencias" class="form-control d-inline-block w-auto text-center" readonly>
                                                <a id="verInasistenciasBtn" href="#" target="_blank" class="btn btn-info btn-sm" style="display: none;">👁️ Ver</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Suspensiones</strong></td>
                                            <td>
                                                <input style="border: none; background-color:transparent" type="text" name="suspenciones" class="form-control d-inline-block w-auto text-center" readonly>
                                                <a id="verSuspencionesBtn" href="#" target="_blank" class="btn btn-info btn-sm" style="display: none;">👁️ Ver</a>
                                            </td>
                                            <td><strong>Cumple Gestión Humana</strong></td>
                                            <td>
                                                @if ($revision->gh_cumple === '1' || $revision->gh_cumple === 1)
                                                    <span class="badge bg-success">✅ SÍ CUMPLE</span>
                                                @elseif ($revision->gh_cumple === '0' || $revision->gh_cumple === 0)
                                                    <span class="badge bg-danger">❌ NO CUMPLE</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ $revision->gh_cumple ?? 'Sin Observaciones' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Observaciones GH</strong></td>
                                            <td colspan="3" class="text-start p-3">{{ $revision->observaciones_gh ?? 'Sin observaciones' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Diligenciado por</strong></td>
                                            <td>{{ $revision->gh_diligenciado_por }}</td>
                                            <td colspan="2">
                                                @if($revision->gh_firma)
                                                    <div class="firma-container d-flex flex-column align-items-center" style="padding: 5px;">
                                                        <img src="{{ asset($revision->gh_firma) }}" 
                                                            style="max-width: 150px; max-height: 80px; border: 1px solid #ddd;"
                                                            onerror="this.onerror=null; this.src='{{ url($revision->gh_firma) }}'">
                                                        <span class="text-muted small">Firmado el {{ \Carbon\Carbon::parse($revision->gh_fecha)->format('d/m/Y') }}</span>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 3: EVALUACIÓN JEFATURA --}}
                    <div class="custom-accordion-item">
                        <h2 class="custom-accordion-header">
                            <button class="custom-accordion-btn" type="button" onclick="toggleCustomAccordion(this, 'collapseThree')">
                                <span><i class="bi bi-person-badge me-2"></i> 3. Evaluación Jefatura</span>
                            </button>
                        </h2>
                        <div id="collapseThree" class="custom-accordion-collapse">
                            <div class="table-responsive bg-white">
                                <table class="table table-bordered table-striped text-start align-middle mb-0">
                                    <tbody>
                                        @if($revision->labor_actual)
                                            <tr>
                                                <td width="25%"><strong>Labor Actual</strong></td>
                                                <td colspan="3">{{ $revision->labor_actual }}</td>
                                            </tr>
                                        @endif
                                        @if($revision->labores_desempenadas)
                                            <tr>
                                                <td><strong>Labores Desempeñadas</strong></td>
                                                <td colspan="3">{{ $revision->labores_desempenadas }}</td>
                                            </tr>
                                        @endif
                                        @if($revision->calidad_labor)
                                            <tr>
                                                <td width="25%"><strong>Calidad Labor</strong></td>
                                                <td width="25%">{{ $revision->calidad_labor }}</td>
                                                <td width="25%"><strong>Cumplimiento</strong></td>
                                                <td width="25%">{{ $revision->cumplimiento }}</td>
                                            </tr>
                                        @endif
                                        @if($revision->productividad || $revision->relaciones)
                                            <tr>
                                                <td><strong>Productividad</strong></td>
                                                <td>{{ $revision->productividad }}</td>
                                                <td><strong>Relaciones</strong></td>
                                                <td>{{ $revision->relaciones }}</td>
                                            </tr>
                                        @endif
                                        @if($revision->otras)
                                            <tr>
                                                <td><strong>Otras Observaciones</strong></td>
                                                <td colspan="3">{{ $revision->otras }}</td>
                                            </tr>
                                        @endif
                                        @if($revision->jefe_diligenciado_por || $revision->jefe_firma)
                                            <tr>
                                                <td><strong>Diligenciado por</strong></td>
                                                <td>{{ $revision->jefe_diligenciado_por }}</td>
                                                <td><strong>Firma</strong></td>
                                                <td>
                                                    @if($revision->jefe_firma)
                                                        <img src="{{ asset($revision->jefe_firma) }}" class="img-thumbnail" style="max-width: 120px; max-height: 60px;">
                                                    @else
                                                        <span class="text-muted">Sin firma registrada</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 4: SEGURIDAD Y SALUD EN EL TRABAJO --}}
                    <div class="custom-accordion-item">
                        <h2 class="custom-accordion-header">
                            <button class="custom-accordion-btn" type="button" onclick="toggleCustomAccordion(this, 'collapseFour')">
                                <span><i class="bi bi-shield-check me-2"></i> 4. Seguridad y Salud en el Trabajo</span>
                            </button>
                        </h2>
                        <div id="collapseFour" class="custom-accordion-collapse">
                            <div class="table-responsive bg-white">
                                <table class="table table-bordered table-striped text-center mx-auto mb-0">
                                    <tbody>
                                        <tr>
                                            <td width="25%"><strong>Cumplimiento SG-SST</strong></td>
                                            <td colspan="3" class="text-start">{{ $revision->cumplimiento_sgsst ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Hábitos y Comportamientos</strong></td>
                                            <td colspan="3" class="text-start">{{ $revision->habitos_comportamientos ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Diligenciado por</strong></td>
                                            <td>{{ $revision->sst_diligenciado_por ?? 'N/A' }}</td>
                                            <td><strong>Firma SST</strong></td>
                                            <td>
                                                @if($revision->sst_firma)
                                                    <img src="{{ asset($revision->sst_firma) }}" class="img-thumbnail" style="max-width: 120px; max-height: 60px;">
                                                @else
                                                    <span class="text-muted">Sin firma registrada</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Fecha</strong></td>
                                            <td>{{ $revision->sst_fecha ? \Carbon\Carbon::parse($revision->sst_fecha)->format('d/m/Y') : 'N/A' }}</td>
                                            <td><strong>¿Cumple con SST?</strong></td>
                                            <td>
                                                @if ($revision->sst_cumple === 'si' || $revision->sst_cumple === 'Si')
                                                    <span class="badge bg-success">✅ SÍ CUMPLE</span>
                                                @elseif ($revision->sst_cumple === 'no' || $revision->sst_cumple === 'No')
                                                    <span class="badge bg-danger">❌ NO CUMPLE</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ $revision->sst_cumple ?? 'Sin Observaciones' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Mensaje a Gerencia</strong></td>
                                            <td colspan="3" class="text-start">{{ $revision->mensaje_gerencia }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 5: FORMULARIO ACTIVO GERENCIA --}}
                    <div class="custom-accordion-item">
                        <h2 class="custom-accordion-header">
                            <button class="custom-accordion-btn" type="button" onclick="toggleCustomAccordion(this, 'collapseFive')">
                                <span><i class="bi bi-building me-2"></i> 5. Formulario de Validación y Aprobación de Gerencia</span>
                            </button>
                        </h2>
                        <div id="collapseFive" class="custom-accordion-collapse">
                            <div class="table-responsive bg-white">
                                <form method="POST" action="{{ route('revision_desempeno.update.gerencia', $revision->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')

                                    <table class="table table-bordered table-hover mb-0 text-center">
                                        <tbody>
                                            <tr>
                                                <td style="width: 25%; font-weight:bold; vertical-align:middle;">Fecha</td>
                                                <td><input type="date" name="fecha_gerencia" class="form-control mx-auto" style="max-width:300px;" value="{{ $revision->fecha_gerencia ?? now()->toDateString() }}"></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">¿Cumple?</td>
                                                <td>
                                                    <select name="gerencia_cumple" class="form-control mx-auto" style="max-width:300px;" required>
                                                        <option value="">Seleccione</option>
                                                        <option value="si" {{ $revision->gerenciaCumpleNormalizado() === 'si' ? 'selected' : '' }}>Sí</option>
                                                        <option value="no" {{ $revision->gerenciaCumpleNormalizado() === 'no' ? 'selected' : '' }}>No</option>
                                                    </select>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">Observaciones</td>
                                                <td><textarea name="observaciones_gerencia" class="form-control mx-auto" style="max-width:600px;" rows="3" required>{{ $revision->observaciones_gerencia }}</textarea></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">Autorizado Por</td>
                                                <td><input type="text" name="autorizado_por" class="form-control bg-light mx-auto" style="max-width:300px;" value="{{ auth()->user()->name ?? $revision->autorizado_por }}" readonly></td>
                                            </tr>
                                            <tr class="bg-light fw-bold">
                                                <td colspan="2">Elaborado / Revisado / Aprobado</td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">Elaborado Por</td>
                                                <td><input type="text" class="form-control bg-light mx-auto" style="max-width:300px;" value="{{ $revision->gh_diligenciado_por ?? 'Sin asignar' }}" readonly></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">Aprobado Por</td>
                                                <td>
                                                    <input type="text" class="form-control bg-light mx-auto" style="max-width:300px;" value="{{ Auth::user()->name }}" readonly>
                                                    <input type="hidden" name="aprobado_por" value="{{ Auth::user()->id }}">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">Fecha Aprobación</td>
                                                <td><input type="date" name="fecha_aprobacion" value="{{ date('Y-m-d') }}" class="form-control mx-auto" style="max-width:300px;"></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:bold; vertical-align:middle;">Firma Autorizado</td>
                                                <td>
                                                    <div id="firma_autorizado-container" class="mb-2 d-flex flex-column align-items-center">
                                                        @if($revision->firma_autorizado)
                                                            <img src="{{ asset($revision->firma_autorizado) }}" style="max-width:150px; max-height:80px; border:1px solid #ddd;">
                                                        @elseif(auth()->user()->firma)
                                                            <img src="{{ asset(auth()->user()->firma) }}" style="max-width:150px; max-height:80px; border:1px solid #ddd;">
                                                        @else
                                                            <div style="width:150px; height:80px; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; color:#999;">Sin Firma</div>
                                                        @endif
                                                    </div>
                                                    <input type="file" name="firma_autorizado" id="firma_autorizado" accept="image/*" class="form-control form-control-sm mx-auto" style="max-width:300px;">
                                                </td>
                                            </tr>
                                            <input hidden type="text" name="estado" value="terminado">
                                            <tr>
                                                <td colspan="2" class="text-center bg-light py-3">
                                                    <button type="submit" class="btn btn-success me-2 px-5"><i class="fas fa-save me-2"></i>Guardar Sección Gerencia</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </form>
                            </div>
                        </div>
                    </div>

                </div> 
            </div>
        </div>
    </div>

    <script>
        function toggleCustomAccordion(buttonElement, targetId) {
            const targetContent = document.getElementById(targetId);
            
            if (!targetContent) return;

            // 1. Si la pestaña clickeada ya está abierta, la cerramos
            if (targetContent.classList.contains('show')) {
                targetContent.classList.remove('show');
                buttonElement.classList.remove('active');
            } else {
                // 2. Cerramos todas las demás pestañas abiertas (Comportamiento Acordeón)
                document.querySelectorAll('.custom-accordion-collapse').forEach(collapse => {
                    collapse.classList.remove('show');
                });
                document.querySelectorAll('.custom-accordion-btn').forEach(btn => {
                    btn.classList.remove('active');
                });

                // 3. Abrimos la pestaña seleccionada
                targetContent.classList.add('show');
                buttonElement.classList.add('active');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // --- TUS CONSULTAS FETCH ASÍNCRONAS ---
            const cedula = '{{ $revision->cedula }}';
            const safeQuery = (url, inputName, btnId) => {
                fetch(url)
                .then(res => res.json())
                .then(data => {
                    const el = document.querySelector(`input[name="${inputName}"]`);
                    const btn = document.getElementById(btnId);
                    if(data.status === 'found') {
                        if(el) el.value = data.total;
                        if(btn) { btn.href = data.detalle_url; btn.style.display = 'inline-block'; }
                    } else {
                        if(el) el.value = 0;
                        if(btn) btn.style.display = 'none';
                    }
                }).catch(e => console.error("Error en query asíncrona", e));
            };

            safeQuery(`/buscar-faltas/${cedula}`, 'faltas_disciplinarias', 'verFaltasBtn');
            safeQuery(`/buscar-llamados/${cedula}`, 'llamados_atencion', 'verLlamadosBtn');
            safeQuery(`/revision/inasistencias/${cedula}`, 'inasistencias', 'verInasistenciasBtn');
            safeQuery(`/revision/suspenciones/${cedula}`, 'suspenciones', 'verSuspencionesBtn');

            fetch(`/revision/sansiones/${cedula}`)
                .then(res => res.json())
                .then(data => {
                    const inputSanciones = document.querySelector('input[name="sanciones"]');
                    const btn = document.getElementById('verSancionesBtn');
                    if (data.status === 'found') {
                        if(inputSanciones) inputSanciones.value = data.total;
                        if(btn) { btn.href = data.detalle_url; btn.style.display = 'inline-block'; }
                    } else {
                        if(inputSanciones) inputSanciones.value = '0';
                        if(btn) btn.style.display = 'none';
                    }
                }).catch(e => console.log(e));
        });

        // Evento previsualización firma
        const inputFirmaAut = document.getElementById('firma_autorizado');
        if(inputFirmaAut) {
            inputFirmaAut.addEventListener('change', function(e) {
                const file = e.target.files[0];
                const container = document.getElementById('firma_autorizado-container');
                if (file && file.type.match('image.*')) {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        container.innerHTML = `<img src="${event.target.result}" style="max-width:150px; max-height:80px; border:1px solid #ddd;">`;
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    </script>
    <x-footer />
</x-app-layout>