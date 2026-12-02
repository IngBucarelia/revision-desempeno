<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal d-flex">
        <x-sidebar /> 

        <div class="container mt-4 d-flex flex-column align-items-center" style="margin-bottom: 150px; width: 70%;">
            <div class="contenido w-100">    
                
                <h2 class="mb-4">Revisión de Desempeño - Zona Gestión Humana</h2>
                
                {{-- BOTÓN CANCELAR SUPERIOR --}}
                <div class="mb-3 text-start w-100">
                    <button class="btn btn-warning btn-sm" onclick="window.location='{{ url()->previous() }}'" style="background:#ab4d1a; color:white; border:none;">
                        <i class="fas fa-edit"></i> Cancelar
                    </button>
                </div>

                {{-- SECCIÓN 1: INFORMACIÓN GENERAL --}}
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center mx-auto mb-4">
                        <thead>
                            <tr>
                                <td colspan="4" style="background-color: rgba(128, 128, 128, 0.1); font-weight: bold;">Información General</td>
                            </tr>
                        </thead>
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
                                <td colspan="2"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- SECCIÓN 2: FORMULARIO DE GESTIÓN HUMANA --}}
                <form method="POST" action="{{ route('revision_desempeno.update.gh', $revision->id) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="table-responsive">
                        <table class="table table-hover table-striped text-center mx-auto">
                            <tbody>
                                {{-- TÍTULO SECCIÓN --}}
                                <tr>
                                    <td colspan="4" style="text-align: center; background-color: rgba(94,128,80,0.416); font-weight: bold;">
                                        Sección Gestión Humana
                                    </td>
                                </tr>

                                {{-- FILA: FALTAS / LLAMADOS --}}
                                <tr>
                                    <td>
                                        <label class="fw-bold">Faltas Disciplinarias</label>
                                        <div class="input-group justify-content-center">
                                            <input type="number" readonly 
                                                class="form-control text-center"
                                                name="faltas_disciplinarias"
                                                style="border: none; background-color: transparent; max-width: 80px;"
                                                value="{{ old('faltas_disciplinarias', $revision->faltas_disciplinarias ?? 0) }}"> 
                                            <a id="verFaltasBtn" href="#" target="_blank" class="btn btn-info btn-sm ms-2 align-self-center" style="display:none;">👁️ Ver Detalles</a>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="fw-bold">Llamados de Atención</label>
                                        <div class="input-group justify-content-center">
                                            <input type="number" readonly
                                                name="llamados_atencion"
                                                style="border: none; background-color: transparent; max-width: 80px;"
                                                class="form-control text-center"
                                                value="{{ old('llamados_atencion', $revision->llamados_atencion ?? 0) }}">
                                            <a id="verLlamadosBtn" href="#" target="_blank" class="btn btn-info btn-sm ms-2 align-self-center" style="display:none;">👁️ Ver</a>
                                        </div>
                                    </td>
                                    <td></td>
                                    <td></td>
                                </tr>

                                {{-- FILA: SANCIONES / INASISTENCIAS / SUSPENSIONES --}}
                                <tr>
                                    <td>
                                        <label class="fw-bold">Sanciones</label>
                                        <div class="d-flex flex-column align-items-center">
                                            <input readonly type="number" name="sanciones"
                                                style="border: none; background-color: transparent; max-width: 80px;"
                                                class="form-control text-center"
                                                value="{{ old('sanciones', $revision->sanciones ?? 0) }}">
                                            <a id="verSancionesBtn" href="#" target="_blank" class="btn btn-info btn-sm mt-1" style="display:none;">👁️ Ver Detalles</a>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="fw-bold">Inasistencias</label>
                                        <div class="d-flex flex-column align-items-center">
                                            <input readonly type="number" name="inasistencias"
                                                style="border: none; background-color: transparent; max-width: 80px;"
                                                class="form-control text-center"
                                                value="{{ old('inasistencias', $revision->inasistencias ?? 0) }}">
                                            <a id="verInasistenciasBtn" href="#" target="_blank" class="btn btn-info btn-sm mt-1" style="display:none;">👁️ Ver</a>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="fw-bold">Suspensiones</label>
                                        <div class="d-flex flex-column align-items-center">
                                            <input readonly type="number" name="suspenciones"
                                                style="border: none; background-color: transparent; max-width: 80px;"
                                                class="form-control text-center"
                                                value="{{ old('suspenciones', $revision->suspenciones ?? 0) }}">
                                            <a id="verSuspencionesBtn" href="#" target="_blank" class="btn btn-info btn-sm mt-1" style="display:none;">👁️ Ver</a>
                                        </div>
                                    </td>
                                    <td></td>
                                </tr>

                                {{-- CUMPLE GH Y OBSERVACIONES --}}
                                <tr>
                                    <td>
                                        <label class="fw-bold">Cumple con Gestión Humana</label>
                                        <select name="gh_cumple" class="form-control mx-auto" style="max-width: 200px;">
                                            <option value="1" {{ old('gh_cumple', $revision->gh_cumple) == 1 ? 'selected' : '' }}>Sí Cumple</option>
                                            <option value="0" {{ old('gh_cumple', $revision->gh_cumple) == 0 ? 'selected' : '' }}>No Cumple</option>
                                        </select>
                                    </td>
                                    <td colspan="3">
                                        <label class="fw-bold">Observaciones GH</label>
                                        <textarea name="observaciones_gh" rows="3" class="form-control textarea-estilizado mx-auto">{{ old('observaciones_gh', $revision->observaciones_gh) }}</textarea>
                                    </td>
                                </tr>

                                {{-- DILIGENCIADO POR + FIRMA --}}
                                <tr>
                                    <td><label class="fw-bold">Diligenciado por</label></td>
                                    <td>
                                        <input type="text" readonly name="gh_diligenciado_por"
                                            value="{{ old('gh_diligenciado_por', auth()->user()->name) }}" class="form-control">
                                    </td>
                                    <td><label class="fw-bold">Firma</label></td>
                                    <td>
                                        @php
                                            $firmaRevision = $revision->gh_firma;
                                            $firmaUsuario  = auth()->user()->firma;
                                        @endphp

                                        <div id="firma-container" class="mb-2">
                                            @if($firmaRevision)
                                                <img src="{{ asset($firmaRevision) }}" id="firma-preview" style="max-width:150px; max-height:80px; border:1px solid #ddd; margin-bottom:10px;">
                                                <small class="text-muted d-block">Firma registrada en la revisión</small>
                                            @elseif($firmaUsuario)
                                                <img src="{{ asset($firmaUsuario) }}" id="firma-preview" style="max-width:150px; max-height:80px; border:1px solid #ddd; margin-bottom:10px;">
                                                <small class="text-muted d-block">Firma tomada del perfil del usuario</small>
                                            @else
                                                <div style="width:150px; height:80px; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; color:#999; margin-bottom:10px;">
                                                    No hay firma registrada
                                                </div>
                                            @endif
                                        </div>

                                        <input type="file" name="gh_firma" id="gh_firma" accept="image/*" class="form-control form-control-sm">
                                        <small class="text-muted d-block mt-1">Formatos: JPG, PNG (máx 2MB)</small>

                                        @if($revision->gh_firma)
                                            <input type="hidden" name="gh_firma_actual" value="{{ $revision->gh_firma }}">
                                        @endif
                                    </td>
                                </tr>

                                {{-- FECHA Y ESTADO OCULTO --}}
                                <tr>
                                    <td><label class="fw-bold">Fecha</label></td>
                                    <td>
                                        <input type="date" name="gh_fecha" class="form-control"
                                            value="{{ old('gh_fecha', $revision->gh_fecha ? \Carbon\Carbon::parse($revision->gh_fecha)->format('Y-m-d') : now()->format('Y-m-d')) }}">
                                    </td>
                                    <td colspan="2">
                                        <input hidden type="text" name="estado" value="diligenciado_gh">
                                    </td>
                                </tr>

                                {{-- BOTÓN GUARDAR SECCIÓN --}}
                                <tr>
                                    <td colspan="4" class="text-center py-4">
                                        <button class="btn btn-success px-5 shadow-sm" type="submit">Guardar Sección GH</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </form>

            </div>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL GESTACIÓN - CENTRADO Y SIN TIEMPO DE AUTOCIERRE     --}}
    {{-- ======================================================== --}}
    @if($esposaEmbarazada)
    <div class="modal fade" id="modalGestacion" tabindex="-1" aria-labelledby="gestacionLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered"> {{-- <- 'modal-dialog-centered' lo pone en el medio exacto --}}
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="gestacionLabel">⚠️ Información Familiar Importante</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <div class="mb-3">
                        <span style="font-size: 50px;">🤰</span>
                    </div>
                    <p class="fs-5">El trabajador <strong>{{ $revision->nombre_trabajador }}</strong> tiene un registro activo de esposa en estado de gestación.</p>
                    <hr>
                    <p class="mb-1"><strong>Esposa:</strong> {{ $esposaEmbarazada->nombre_esposa }}</p>
                    <p class="mb-0 text-muted"><strong>Fecha de Soporte:</strong> {{ $esposaEmbarazada->fecha_documento }}</p>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Entendido</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL REGISTRO EXITOSO (SOLO SE PRESENTA CUANDO LA ACCIÓN DEL SERVIDOR RESPONDE OK) --}}
    @if(session('success'))
    <div class="modal fade" id="registroExitoso" tabindex="-1" aria-labelledby="registroExitosoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="registroExitosoLabel">¡Operación Exitosa!</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <span style="font-size: 40px; color: #198754;">✔️</span>
                    <p class="mt-2 fs-5">{{ session('success') }}</p>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">Aceptar</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <style>
        .textarea-estilizado {
            width: 100%;
            max-width: 600px;
            height: 150px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            resize: vertical;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }
        .textarea-estilizado:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
        }
    </style>

    {{-- SCRIPTS DE BOOTSTRAP Y CONTADORES ASÍNCRONOS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cedula = '{{ $revision->cedula }}';
            
            const cargarDato = (url, inputName, btnId) => {
                fetch(url)
                .then(res => res.json())
                .then(data => {
                    const input = document.querySelector(`input[name="${inputName}"]`);
                    const btn = document.getElementById(btnId);
                    
                    if (data.status === 'found') {
                        if(input) input.value = data.total;
                        if(btn) {
                            btn.href = data.detalle_url;
                            btn.style.display = 'inline-block';
                        }
                    } else {
                        if(input) input.value = 0;
                        if(btn) btn.style.display = 'none';
                    }
                })
                .catch(err => console.error("Error cargando: " + url, err));
            };

            cargarDato(`/buscar-faltas/${cedula}`, 'faltas_disciplinarias', 'verFaltasBtn');
            cargarDato(`/buscar-llamados/${cedula}`, 'llamados_atencion', 'verLlamadosBtn');
            cargarDato(`/revision/inasistencias/${cedula}`, 'inasistencias', 'verInasistenciasBtn');
            cargarDato(`/revision/sansiones/${cedula}`, 'sanciones', 'verSancionesBtn');
            cargarDato(`/revision/suspenciones/${cedula}`, 'suspenciones', 'verSuspencionesBtn');

            // Previsualización de Firma
            const fileInput = document.getElementById('gh_firma');
            if(fileInput) {
                fileInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file && file.type.match('image.*')) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            const container = document.getElementById('firma-container');
                            container.innerHTML = `<img src="${event.target.result}" id="firma-preview" style="max-width:150px; max-height:80px; border:1px solid #ddd; margin-bottom:10px;">`;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            // LANZAR MODAL GESTACIÓN (MANUAL ÚNICO - SIN TEMPORIZADORES)
            @if($esposaEmbarazada)
                var elementModal = document.getElementById('modalGestacion');
                if(elementModal){
                    var modGestacion = new bootstrap.Modal(elementModal, {
                        backdrop: 'static', // Obliga a interactuar con los botones del modal para cerrarlo
                        keyboard: false
                    });
                    modGestacion.show();
                }
            @endif

            // LANZAR MODAL ÉXITO SÓLO CUANDO EXISTE SESIÓN DE ENVÍO EXITOSO
            @if(session('success'))
                var elementExito = document.getElementById('registroExitoso');
                if(elementExito){
                    var modExito = new bootstrap.Modal(elementExito);
                    modExito.show();
                }
            @endif
        });
    </script>

    <x-footer />
</x-app-layout>