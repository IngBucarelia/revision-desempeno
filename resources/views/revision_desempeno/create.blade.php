<x-app-layout>
    <x-appbar />
    
    <div class="contenedor-principal d-flex">
        <x-sidebar />

        <div class="main-content">
            <div class="form-wrapper">
                <h2 class="form-title">Crear Revisión de Desempeño</h2>
            
            <form method="POST" action="{{ route('revision_desempeno.store') }}">
                @csrf
                <div class="card revision-card shadow-lg border-0">
                    <div class="card-header revision-header">
                        <h4 class="mb-0"><i class="fas fa-clipboard-check me-2"></i> Información General</h4>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <label class="form-label">Fecha Solicitud</label>
                                <input type="date" name="fecha_solicitud" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Documento</label>
                                <input type="number" name="cedula" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Nombre Trabajador</label>
                                <input type="text" name="nombre_trabajador" class="form-control" readonly>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Cargo</label>
                                <input type="text" name="cargo" class="form-control" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Fecha Ingreso</label>
                                <input id="create-fecha-ingreso" type="date" name="fecha_ingreso" class="form-control" readonly>
                                <small id="create-fecha-ingreso-hint" class="text-success" hidden>Fecha de otro año: puedes actualizarla.</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Fecha Terminación</label>
                                <input id="create-fecha-terminacion" type="date" name="fecha_terminacion" class="form-control" readonly>
                                <small id="create-fecha-terminacion-hint" class="text-success" hidden>Fecha de otro año: puedes actualizarla.</small>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Prórrogas</label>
                                <div class="input-group">
                                    <input type="text" name="prorrogas" class="form-control">
                                    <a id="verProrrogasBtn" href="#" target="_blank" class="btn btn-outline-primary" style="display:none;">Ver</a>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Fecha Vencimiento</label>
                                <input type="date" name="fecha_vencimiento" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Gestión Humana</label>
                                <select name="asignado_gh" class="form-select" required>
                                    <option value="">Seleccione</option>
                                    @foreach($empleadosGestionHumana as $empleadoGH)
                                        <option value="{{ $empleadoGH->id }}">{{ $empleadoGH->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Jefe Responsable</label>
                                <select name="jefe" class="form-select" required>
                                    <option value="">Seleccione</option>
                                    @foreach($jefe as $jefes)
                                        <option value="{{ $jefes->id }}">{{ $jefes->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Responsable SST</label>
                                <select name="asignado_sst" class="form-select" required>
                                    <option value="">Seleccione</option>
                                    @foreach($empleadosSst as $empleadoSst)
                                        <option value="{{ $empleadoSst->id }}">{{ $empleadoSst->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Elaborado por</label>
                                <input type="text" class="form-control" value="{{ Auth::user()->name }}" readonly>
                                <input type="hidden" name="elaborado_por" value="{{ Auth::user()->id }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-success">Estado</label>
                                <div class="alert alert-success py-2 mb-0 border-0 text-center">Pendiente GH, Jefatura y SST</div>
                                <input hidden type="text" name="estado" value="gh">
                            </div>
                        </div>

                        <div id="create-gestacion-alert" class="alert alert-warning mt-3" role="status" hidden>
                            <strong>Gestación activa registrada.</strong>
                            <span id="create-gestacion-detail">—</span>
                        </div>

                        <div class="d-flex gap-3 mt-5 justify-content-center">
                            <button type="submit" class="btn btn-success btn-lg px-5">💾 Guardar y Continuar</button>
                            <button type="button" onclick="window.location='{{ url()->previous() }}'" class="btn btn-outline-danger btn-lg px-5">Cancelar</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        </div>
    </div>

    <style>
        /* Forzar fondo blanco y texto oscuro eliminando cualquier herencia de fondo negro */
        body, .contenedor-principal { background-color: #ffffff !important; color: #333 !important; }
        
        .main-content { flex: 1; padding: 20px; }
        .form-wrapper { max-width: 1000px; margin: 0 auto; }
        
        .form-title { color: #1b5e20; text-align: center; margin-bottom: 30px; font-weight: bold; }
        .card-header-custom { background: #1b5e20 !important; color: #fff; padding: 15px; border-radius: 8px 8px 0 0; font-weight: bold; }
        
        label { font-size: 0.85rem; font-weight: 600; color: #555; margin-bottom: 5px; display: block; }
        .form-control { border: 1px solid #ccc !important; border-radius: 4px; padding: 8px; }
        
        .btn-success { background: #2e7d32 !important; border: none; }
    </style>
        <script>
            const currentYear = new Date().getFullYear();
            const configureContractDate = (field, hint, value) => {
                if (!field) return;
                const normalizedValue = String(value || '').slice(0, 10);
                const match = normalizedValue.match(/^(\d{4})-/);
                const editable = Boolean(match && Number(match[1]) !== currentYear);
                field.value = normalizedValue;
                field.readOnly = !editable;
                hint.hidden = !editable;
            };

            document.querySelector('input[name="cedula"]').addEventListener('change', function () {
            const documento = this.value;

            // ================= EMPLEADO =================
            fetch(`/buscar-empleado/${documento}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'found') {
                        document.querySelector('input[name="cedula"]').value = data.empleado.codigo;
                        document.querySelector('input[name="nombre_trabajador"]').value = data.empleado.nombre;
                        document.querySelector('input[name="cargo"]').value = data.empleado.labor ?? '';
                        configureContractDate(
                            document.getElementById('create-fecha-ingreso'),
                            document.getElementById('create-fecha-ingreso-hint'),
                            data.empleado.fecha_ingreso
                        );
                        configureContractDate(
                            document.getElementById('create-fecha-terminacion'),
                            document.getElementById('create-fecha-terminacion-hint'),
                            data.empleado.fecha_terminacion
                        );

                        const gestacionAlert = document.getElementById('create-gestacion-alert');
                        const gestacionDetail = document.getElementById('create-gestacion-detail');
                        gestacionAlert.hidden = !data.gestacion;
                        if (data.gestacion) {
                            gestacionDetail.textContent = `Beneficiaria: ${data.gestacion.nombre_esposa || '—'} · Soporte: ${data.gestacion.fecha_documento || '—'}`;
                        }
                    } else {
                        alert('El usuario no existe. Por favor crear empleado.');
                        window.location.href = '/empleados/create';
                    }
                });

            // ================= PRORROGAS =================
            fetch(`/buscar-prorrogas/${documento}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'found') {

                        document.querySelector('input[name="prorrogas"]').value = data.total;

                        // 👇 ESTA ES LA QUE TE INTERESA
                        document.querySelector('input[name="fecha_vencimiento"]').value = data.ultima_fecha;

                        const btn = document.getElementById('verProrrogasBtn');
                        btn.href = data.detalle_url;
                        btn.style.display = 'inline-block';

                    } else {

                        document.querySelector('input[name="prorrogas"]').value = 0;
                        document.querySelector('input[name="fecha_vencimiento"]').value = '';

                        document.getElementById('verProrrogasBtn').style.display = 'none';
                    }
                });
        });
            </script>
            
          
        
         
<x-footer />
</x-app-layout>



