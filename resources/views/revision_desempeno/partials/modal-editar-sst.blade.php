{{-- MODAL: EDITAR REVISIÓN - SST --}}
<dialog
    id="modal-editar-sst"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-editar-sst-title"
    @if ($autoOpenStage === 'sst') data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-editar-sst-title" class="corp-dialog-title">Revisar desempeño · Seguridad y Salud</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-sst" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-editar-sst"
        class="corp-dialog-body"
        method="POST"
        action="#"
        data-action-template="{{ route('revision_desempeno.update.sst', '__ID__') }}"
        enctype="multipart/form-data"
        data-module-form
        aria-labelledby="modal-editar-sst-title"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal_stage" value="sst">
        <input type="hidden" name="_revision_id" value="">
        <input type="hidden" name="estado" value="gerencia">

        @if ($autoOpenStage === 'sst' && $errors->any())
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
            <span id="sst-edit-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">R</span>
            <div class="view-empleado-head-copy">
                <h2 id="sst-edit-name" class="view-empleado-name">—</h2>
                <p id="sst-edit-subtitle" class="view-empleado-sub">—</p>
                <span class="table-pill table-pill--amber">Seguridad y Salud</span>
            </div>
        </div>

        <dl class="profile-dl">
            <div class="profile-fact-item">
                <dt>Cargo</dt>
                <dd id="sst-edit-cargo">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha solicitud</dt>
                <dd id="sst-edit-fecha-solicitud" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha ingreso</dt>
                <dd id="sst-edit-fecha-ingreso" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Terminación del contrato</dt>
                <dd id="sst-edit-fecha-terminacion" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Responsable</dt>
                <dd id="sst-edit-responsable">—</dd>
            </div>
        </dl>

        <details class="corp-details">
            <summary>Ver evaluación de Gestión Humana</summary>
            <dl class="profile-dl">
                <div class="profile-fact-item">
                    <dt>¿Cumple?</dt>
                    <dd id="sst-edit-gh-cumple">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Diligenciado por</dt>
                    <dd id="sst-edit-gh-diligenciado">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha</dt>
                    <dd id="sst-edit-gh-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Firma</dt>
                    <dd>
                        <div class="revision-signature-box">
                            <img id="sst-edit-gh-firma" class="revision-signature-img" alt="Firma de Gestión Humana" hidden>
                            <span id="sst-edit-gh-firma-empty" class="corp-hint">Sin firma registrada</span>
                        </div>
                    </dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Observaciones</dt>
                    <dd id="sst-edit-gh-observaciones" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Faltas disciplinarias</dt>
                    <dd><span id="sst-edit-gh-faltas">0</span> <a data-historial-link="faltas" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Llamados de atención</dt>
                    <dd><span id="sst-edit-gh-llamados">0</span> <a data-historial-link="llamados" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Sanciones</dt>
                    <dd><span id="sst-edit-gh-sanciones">0</span> <a data-historial-link="sanciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Inasistencias</dt>
                    <dd><span id="sst-edit-gh-inasistencias">0</span> <a data-historial-link="inasistencias" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Suspensiones</dt>
                    <dd><span id="sst-edit-gh-suspenciones">0</span> <a data-historial-link="suspenciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
            </dl>
        </details>

        <details class="corp-details">
            <summary>Ver evaluación de Jefatura</summary>
            <dl class="profile-dl">
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Labor actual</dt>
                    <dd id="sst-edit-jefe-labor" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Labores desempeñadas</dt>
                    <dd id="sst-edit-jefe-labores" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Calidad laboral</dt>
                    <dd id="sst-edit-jefe-calidad" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Cumplimiento</dt>
                    <dd id="sst-edit-jefe-cumplimiento" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Productividad</dt>
                    <dd id="sst-edit-jefe-productividad" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Relaciones</dt>
                    <dd id="sst-edit-jefe-relaciones" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Otras observaciones</dt>
                    <dd id="sst-edit-jefe-otras" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>¿Cumple?</dt>
                    <dd id="sst-edit-jefe-cumple">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Diligenciado por</dt>
                    <dd id="sst-edit-jefe-diligenciado">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha</dt>
                    <dd id="sst-edit-jefe-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Firma</dt>
                    <dd>
                        <div class="revision-signature-box">
                            <img id="sst-edit-jefe-firma" class="revision-signature-img" alt="Firma de jefatura" hidden>
                            <span id="sst-edit-jefe-firma-empty" class="corp-hint">Sin firma registrada</span>
                        </div>
                    </dd>
                </div>
            </dl>
        </details>

        <div class="corp-field">
            <label for="sst-edit-cumplimiento_sgsst" class="corp-label">Cumplimiento SG-SST</label>
            <textarea id="sst-edit-cumplimiento_sgsst" name="cumplimiento_sgsst" class="corp-textarea" rows="4"></textarea>
        </div>

        <div class="corp-field">
            <label for="sst-edit-habitos_comportamientos" class="corp-label">Hábitos y comportamientos</label>
            <textarea id="sst-edit-habitos_comportamientos" name="habitos_comportamientos" class="corp-textarea" rows="4"></textarea>
        </div>

        <div class="corp-field">
            <label for="sst-edit-mensaje_gerencia" class="corp-label">Mensaje a gerencia</label>
            <textarea id="sst-edit-mensaje_gerencia" name="mensaje_gerencia" class="corp-textarea" rows="4"></textarea>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="sst-edit-cumple" class="corp-label">¿Cumple con SST?</label>
                <select id="sst-edit-cumple" name="sst_cumple" class="corp-select">
                    <option value="">Seleccione</option>
                    <option value="Si">Sí</option>
                    <option value="No">No</option>
                </select>
            </div>

            <div class="corp-field">
                <label for="sst-edit-fecha" class="corp-label">Fecha <span aria-hidden="true">*</span></label>
                <input id="sst-edit-fecha" type="date" name="sst_fecha" class="corp-input" required>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="sst-edit-diligenciado" class="corp-label">Diligenciado por <span aria-hidden="true">*</span></label>
                <input id="sst-edit-diligenciado" type="text" name="sst_diligenciado_por" class="corp-input" value="{{ auth()->user()->name }}" readonly required>
            </div>

            <div class="corp-field">
                <label for="sst-edit-firma" class="corp-label">Firma</label>
                <div class="revision-signature-box">
                    <img id="sst-edit-firma-img" class="revision-signature-img" alt="Firma de SST" hidden>
                    <span id="sst-edit-firma-empty" class="corp-hint">Sin firma registrada</span>
                </div>
                <input id="sst-edit-firma" type="file" name="sst_firma" class="corp-input corp-input--file" accept="image/*" data-signature-input data-preview-target="sst-edit-firma-img" data-empty-target="sst-edit-firma-empty">
                <p class="corp-hint">Formatos JPG o PNG, máximo 2 MB. Si no adjuntas una nueva firma se conserva la actual.</p>
                <input type="hidden" name="sst_firma_actual" id="sst-edit-firma-actual" value="">
            </div>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-sst" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Guardar y enviar a gerencia</button>
        </footer>
    </form>
</dialog>
