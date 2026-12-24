{{-- MODAL: CREAR REVISIÓN DE DESEMPEÑO --}}
<dialog
    id="modal-crear-revision"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-crear-revision-title"
    @if ($errors->any() && ! old('_modal_stage')) data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-crear-revision-title" class="corp-dialog-title">Nueva revisión de desempeño</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-revision" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-crear-revision"
        class="corp-dialog-body"
        method="POST"
        action="{{ route('revision_desempeno.store') }}"
        data-module-form
        aria-labelledby="modal-crear-revision-title"
    >
        @csrf

        @if ($errors->any() && ! old('_modal_stage'))
            <div class="corp-dialog-server-errors" role="alert">
                <strong>Revisa los datos ingresados:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="create-revision-fecha-solicitud" class="corp-label">Fecha solicitud <span aria-hidden="true">*</span></label>
                <input
                    id="create-revision-fecha-solicitud"
                    type="date"
                    name="fecha_solicitud"
                    class="corp-input"
                    value="{{ old('fecha_solicitud', date('Y-m-d')) }}"
                    required
                >
            </div>

            <div class="corp-field">
                <label for="create-revision-cedula" class="corp-label">Documento del trabajador <span aria-hidden="true">*</span></label>
                <input
                    id="create-revision-cedula"
                    type="number"
                    name="cedula"
                    class="corp-input"
                    value="{{ old('cedula') }}"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="Ej: 12345678"
                    required
                >
                <p class="corp-hint">Al ingresar la cédula se cargan nombre, cargo y fechas del empleado.</p>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="create-revision-nombre" class="corp-label">Nombre del trabajador</label>
                <input id="create-revision-nombre" type="text" name="nombre_trabajador" class="corp-input" value="{{ old('nombre_trabajador') }}" readonly>
            </div>

            <div class="corp-field">
                <label for="create-revision-cargo" class="corp-label">Cargo</label>
                <input id="create-revision-cargo" type="text" name="cargo" class="corp-input" value="{{ old('cargo') }}" readonly>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="create-revision-fecha-ingreso" class="corp-label">Fecha de ingreso</label>
                <input id="create-revision-fecha-ingreso" type="date" name="fecha_ingreso" class="corp-input" value="{{ old('fecha_ingreso') }}" readonly>
                <p id="create-revision-fecha-ingreso-hint" class="corp-hint" hidden>Fecha de otro año: puedes actualizarla.</p>
            </div>

            <div class="corp-field">
                <label for="create-revision-fecha-terminacion" class="corp-label">Fecha de terminación</label>
                <input id="create-revision-fecha-terminacion" type="date" name="fecha_terminacion" class="corp-input" value="{{ old('fecha_terminacion') }}" readonly>
                <p id="create-revision-fecha-terminacion-hint" class="corp-hint" hidden>Fecha de otro año: puedes actualizarla.</p>
            </div>
        </div>

        <div id="create-revision-gestacion-alert" class="corp-note" role="status" hidden>
            <strong>Gestación activa registrada.</strong>
            <span id="create-revision-gestacion-detail">—</span>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="create-revision-prorrogas" class="corp-label">Prórrogas</label>
                <div class="revision-input-with-link">
                    <input id="create-revision-prorrogas" type="text" name="prorrogas" class="corp-input" value="{{ old('prorrogas') }}">
                    <a id="create-revision-ver-prorrogas" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                </div>
            </div>

            <div class="corp-field">
                <label for="create-revision-fecha-vencimiento" class="corp-label">Fecha de vencimiento</label>
                <input id="create-revision-fecha-vencimiento" type="date" name="fecha_vencimiento" class="corp-input" value="{{ old('fecha_vencimiento') }}">
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="create-revision-asignado-gh" class="corp-label">Gestión Humana <span aria-hidden="true">*</span></label>
                <select id="create-revision-asignado-gh" name="asignado_gh" class="corp-select" required>
                    <option value="">Seleccione un responsable</option>
                    @foreach ($empleadosGestionHumana as $empleadoGH)
                        <option value="{{ $empleadoGH->id }}" @selected(old('asignado_gh') == $empleadoGH->id)>{{ $empleadoGH->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="corp-field">
                <label for="create-revision-jefe" class="corp-label">Jefe responsable <span aria-hidden="true">*</span></label>
                <select id="create-revision-jefe" name="jefe" class="corp-select" required>
                    <option value="">Seleccione un jefe</option>
                    @foreach ($jefesResponsables as $jefeResponsable)
                        <option value="{{ $jefeResponsable->id }}" @selected(old('jefe') == $jefeResponsable->id)>{{ $jefeResponsable->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="create-revision-sst" class="corp-label">Responsable SST <span aria-hidden="true">*</span></label>
                <select id="create-revision-sst" name="asignado_sst" class="corp-select" required>
                    <option value="">Seleccione un responsable de SST</option>
                    @foreach ($empleadosSst as $empleadoSst)
                        <option value="{{ $empleadoSst->id }}" @selected(old('asignado_sst') == $empleadoSst->id)>{{ $empleadoSst->name }}</option>
                    @endforeach
                </select>
                <p class="corp-hint">Gestión Humana, Jefatura y SST podrán revisar esta evaluación al mismo tiempo.</p>
            </div>

            <div class="corp-field">
                <label for="create-revision-elaborado-por" class="corp-label">Elaborado por</label>
                <input id="create-revision-elaborado-por" type="text" class="corp-input" value="{{ auth()->user()->name }}" readonly>
                <input type="hidden" name="elaborado_por" value="{{ auth()->id() }}">
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <span class="corp-label">Estado inicial</span>
                <div class="corp-static-value">Pendiente GH, Jefatura y SST</div>
                <input type="hidden" name="estado" value="gh">
            </div>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-revision" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Guardar y continuar</button>
        </footer>
    </form>
</dialog>
