{{-- MODAL: EDITAR REVISIÓN - JEFATURA --}}
<dialog
    id="modal-editar-jefe"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-editar-jefe-title"
    @if ($autoOpenStage === 'jefe') data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-editar-jefe-title" class="corp-dialog-title">Revisar desempeño · Jefatura</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-jefe" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-editar-jefe"
        class="corp-dialog-body"
        method="POST"
        action="#"
        data-action-template="{{ route('revision_desempeno.update.jefe', '__ID__') }}"
        enctype="multipart/form-data"
        data-module-form
        aria-labelledby="modal-editar-jefe-title"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal_stage" value="jefe">
        <input type="hidden" name="_revision_id" value="">
        <input type="hidden" name="estado" id="jefe-edit-estado" value="sst">

        @if ($autoOpenStage === 'jefe' && $errors->any())
            <div class="corp-dialog-server-errors" role="alert">
                <strong>Revisa los datos ingresados:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @else
            <div class="corp-dialog-server-errors" role="alert" hidden></div>
        @endif

        <div class="view-empleado-head">
            <span id="jefe-edit-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">R</span>
            <div class="view-empleado-head-copy">
                <h2 id="jefe-edit-name" class="view-empleado-name">—</h2>
                <p id="jefe-edit-subtitle" class="view-empleado-sub">—</p>
                <span class="table-pill table-pill--teal">Jefatura</span>
            </div>
        </div>

        <dl class="profile-dl">
            <div class="profile-fact-item">
                <dt>Cargo</dt>
                <dd id="jefe-edit-cargo">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha solicitud</dt>
                <dd id="jefe-edit-fecha-solicitud" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha ingreso</dt>
                <dd id="jefe-edit-fecha-ingreso" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Terminación del contrato</dt>
                <dd id="jefe-edit-fecha-terminacion" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Responsable</dt>
                <dd id="jefe-edit-responsable">—</dd>
            </div>
        </dl>

        <details class="corp-details">
            <summary>Ver evaluación de Gestión Humana</summary>
            <dl class="profile-dl">
                <div class="profile-fact-item">
                    <dt>¿Cumple?</dt>
                    <dd id="jefe-edit-gh-cumple">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Diligenciado por</dt>
                    <dd id="jefe-edit-gh-diligenciado">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha</dt>
                    <dd id="jefe-edit-gh-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Firma</dt>
                    <dd>
                        <div class="revision-signature-box">
                            <img id="jefe-edit-gh-firma" class="revision-signature-img" alt="Firma de Gestión Humana" hidden>
                            <span id="jefe-edit-gh-firma-empty" class="corp-hint">Sin firma registrada</span>
                        </div>
                    </dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Observaciones</dt>
                    <dd id="jefe-edit-gh-observaciones" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Faltas disciplinarias</dt>
                    <dd><span id="jefe-edit-gh-faltas">0</span> <a data-historial-link="faltas" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Llamados de atención</dt>
                    <dd><span id="jefe-edit-gh-llamados">0</span> <a data-historial-link="llamados" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Sanciones</dt>
                    <dd><span id="jefe-edit-gh-sanciones">0</span> <a data-historial-link="sanciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Inasistencias</dt>
                    <dd><span id="jefe-edit-gh-inasistencias">0</span> <a data-historial-link="inasistencias" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Suspensiones</dt>
                    <dd><span id="jefe-edit-gh-suspenciones">0</span> <a data-historial-link="suspenciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
            </dl>
        </details>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="jefe-edit-labor_actual" class="corp-label">Labor actual <span aria-hidden="true">*</span></label>
                <textarea id="jefe-edit-labor_actual" name="labor_actual" class="corp-textarea" rows="3" required></textarea>
            </div>

            <div class="corp-field">
                <label for="jefe-edit-labores_desempenadas" class="corp-label">Labores desempeñadas <span aria-hidden="true">*</span></label>
                <textarea id="jefe-edit-labores_desempenadas" name="labores_desempenadas" class="corp-textarea" rows="3" required></textarea>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="jefe-edit-calidad_labor" class="corp-label">Calidad laboral <span aria-hidden="true">*</span></label>
                <textarea id="jefe-edit-calidad_labor" name="calidad_labor" class="corp-textarea" rows="3" required></textarea>
            </div>

            <div class="corp-field">
                <label for="jefe-edit-cumplimiento" class="corp-label">Cumplimiento <span aria-hidden="true">*</span></label>
                <textarea id="jefe-edit-cumplimiento" name="cumplimiento" class="corp-textarea" rows="3" required></textarea>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="jefe-edit-productividad" class="corp-label">Productividad <span aria-hidden="true">*</span></label>
                <textarea id="jefe-edit-productividad" name="productividad" class="corp-textarea" rows="3" required></textarea>
            </div>

            <div class="corp-field">
                <label for="jefe-edit-relaciones" class="corp-label">Relaciones <span aria-hidden="true">*</span></label>
                <textarea id="jefe-edit-relaciones" name="relaciones" class="corp-textarea" rows="3" required></textarea>
            </div>
        </div>

        <div class="corp-field">
            <label for="jefe-edit-otras" class="corp-label">Otras observaciones <span aria-hidden="true">*</span></label>
            <textarea id="jefe-edit-otras" name="otras" class="corp-textarea" rows="3" required></textarea>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="jefe-edit-cumple" class="corp-label">¿Cumple? <span aria-hidden="true">*</span></label>
                <select id="jefe-edit-cumple" name="jefe_cumple" class="corp-select" required>
                    <option value="">Seleccione</option>
                    <option value="Si">Sí</option>
                    <option value="No">No</option>
                </select>
            </div>

            <div class="corp-field">
                <label for="jefe-edit-fecha" class="corp-label">Fecha</label>
                <input id="jefe-edit-fecha" type="date" name="jefe_fecha" class="corp-input" readonly required>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="jefe-edit-diligenciado" class="corp-label">Diligenciado por <span aria-hidden="true">*</span></label>
                <input id="jefe-edit-diligenciado" type="text" name="jefe_diligenciado_por" class="corp-input" value="{{ auth()->user()->name }}" readonly required>
            </div>

            <div class="corp-field">
                <label for="jefe-edit-inmediato" class="corp-label">Jefe inmediato del empleado <span aria-hidden="true">*</span></label>
                <input id="jefe-edit-inmediato" type="text" name="jefe_inmediato" class="corp-input" value="{{ auth()->user()->name }}" required>
            </div>
        </div>

        <div id="jefe-director-note" class="corp-note" hidden>
            Esta revisión pasará al estado pendiente de aprobación del Director Agronómico.
        </div>

        <div id="jefe-asignacion-sst" class="corp-field">
            <label for="jefe-edit-asignado-sst" class="corp-label">Asignado SST <span aria-hidden="true">*</span></label>
            <select id="jefe-edit-asignado-sst" name="asignado_sst" class="corp-select" required>
                <option value="">Seleccione un responsable de SST</option>
                @foreach ($empleadosSst as $empleadoSst)
                    <option value="{{ $empleadoSst->id }}">{{ $empleadoSst->name }}</option>
                @endforeach
            </select>
            <p class="corp-hint">Al guardar, la revisión quedará pendiente de aprobación y asignación a SST.</p>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="jefe-edit-firma" class="corp-label">Firma</label>
                <div class="revision-signature-box">
                    <img id="jefe-edit-firma-img" class="revision-signature-img" alt="Firma de jefatura" hidden>
                    <span id="jefe-edit-firma-empty" class="corp-hint">Sin firma registrada</span>
                </div>
                <input id="jefe-edit-firma" type="file" name="jefe_firma" class="corp-input corp-input--file" accept="image/*" data-signature-input data-preview-target="jefe-edit-firma-img" data-empty-target="jefe-edit-firma-empty">
                <p class="corp-hint">Formatos JPG o PNG, máximo 2 MB. Si no adjuntas una nueva firma se conserva la actual.</p>
                <input type="hidden" name="jefe_firma_actual" id="jefe-edit-firma-actual" value="">
            </div>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-jefe" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Guardar evaluación</button>
        </footer>
    </form>
</dialog>
