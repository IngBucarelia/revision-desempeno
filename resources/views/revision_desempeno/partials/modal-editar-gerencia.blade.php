{{-- MODAL: EDITAR REVISIÓN - GERENCIA --}}
<dialog
    id="modal-editar-gerencia"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-editar-gerencia-title"
    @if ($autoOpenStage === 'gerencia') data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-editar-gerencia-title" class="corp-dialog-title">Revisar desempeño · Gerencia</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-gerencia" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-editar-gerencia"
        class="corp-dialog-body"
        method="POST"
        action="#"
        data-action-template="{{ route('revision_desempeno.update.gerencia', '__ID__') }}"
        enctype="multipart/form-data"
        data-module-form
        aria-labelledby="modal-editar-gerencia-title"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal_stage" value="gerencia">
        <input type="hidden" name="_revision_id" value="">
        <input type="hidden" name="estado" value="terminado">
        <input type="hidden" name="aprobado_por" value="{{ auth()->id() }}">

        @if ($autoOpenStage === 'gerencia' && $errors->any())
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
            <span id="gcia-edit-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">R</span>
            <div class="view-empleado-head-copy">
                <h2 id="gcia-edit-name" class="view-empleado-name">—</h2>
                <p id="gcia-edit-subtitle" class="view-empleado-sub">—</p>
                <span class="table-pill table-pill--rose">Gerencia</span>
            </div>
        </div>

        <dl class="profile-dl">
            <div class="profile-fact-item">
                <dt>Cargo</dt>
                <dd id="gcia-edit-cargo">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha solicitud</dt>
                <dd id="gcia-edit-fecha-solicitud" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha ingreso</dt>
                <dd id="gcia-edit-fecha-ingreso" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Terminación del contrato</dt>
                <dd id="gcia-edit-fecha-terminacion" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Responsable</dt>
                <dd id="gcia-edit-responsable">—</dd>
            </div>
        </dl>

        <details class="corp-details">
            <summary>Ver evaluación de Gestión Humana</summary>
            <dl class="profile-dl">
                <div class="profile-fact-item">
                    <dt>¿Cumple?</dt>
                    <dd id="gcia-edit-gh-cumple">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Diligenciado por</dt>
                    <dd id="gcia-edit-gh-diligenciado">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha</dt>
                    <dd id="gcia-edit-gh-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Firma</dt>
                    <dd>
                        <div class="revision-signature-box">
                            <img id="gcia-edit-gh-firma" class="revision-signature-img" alt="Firma de Gestión Humana" hidden>
                            <span id="gcia-edit-gh-firma-empty" class="corp-hint">Sin firma registrada</span>
                        </div>
                    </dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Observaciones</dt>
                    <dd id="gcia-edit-gh-observaciones" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Faltas disciplinarias</dt>
                    <dd><span id="gcia-edit-gh-faltas">0</span> <a data-historial-link="faltas" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Llamados de atención</dt>
                    <dd><span id="gcia-edit-gh-llamados">0</span> <a data-historial-link="llamados" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Sanciones</dt>
                    <dd><span id="gcia-edit-gh-sanciones">0</span> <a data-historial-link="sanciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Inasistencias</dt>
                    <dd><span id="gcia-edit-gh-inasistencias">0</span> <a data-historial-link="inasistencias" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Suspensiones</dt>
                    <dd><span id="gcia-edit-gh-suspenciones">0</span> <a data-historial-link="suspenciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a></dd>
                </div>
            </dl>
        </details>

        <details class="corp-details">
            <summary>Ver evaluación de Jefatura</summary>
            <dl class="profile-dl">
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Labor actual</dt>
                    <dd id="gcia-edit-jefe-labor" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Labores desempeñadas</dt>
                    <dd id="gcia-edit-jefe-labores" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Calidad laboral</dt>
                    <dd id="gcia-edit-jefe-calidad" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Cumplimiento</dt>
                    <dd id="gcia-edit-jefe-cumplimiento" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Productividad</dt>
                    <dd id="gcia-edit-jefe-productividad" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Relaciones</dt>
                    <dd id="gcia-edit-jefe-relaciones" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Otras observaciones</dt>
                    <dd id="gcia-edit-jefe-otras" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>¿Cumple?</dt>
                    <dd id="gcia-edit-jefe-cumple">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Diligenciado por</dt>
                    <dd id="gcia-edit-jefe-diligenciado">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha</dt>
                    <dd id="gcia-edit-jefe-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Firma</dt>
                    <dd>
                        <div class="revision-signature-box">
                            <img id="gcia-edit-jefe-firma" class="revision-signature-img" alt="Firma de jefatura" hidden>
                            <span id="gcia-edit-jefe-firma-empty" class="corp-hint">Sin firma registrada</span>
                        </div>
                    </dd>
                </div>
            </dl>
        </details>

        <details class="corp-details">
            <summary>Ver evaluación de Seguridad y Salud</summary>
            <dl class="profile-dl">
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Cumplimiento SG-SST</dt>
                    <dd id="gcia-edit-sst-cumplimiento" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Hábitos y comportamientos</dt>
                    <dd id="gcia-edit-sst-habitos" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item" style="grid-column: 1 / -1;">
                    <dt>Mensaje a gerencia</dt>
                    <dd id="gcia-edit-sst-mensaje" class="revision-text-block">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>¿Cumple?</dt>
                    <dd id="gcia-edit-sst-cumple">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Diligenciado por</dt>
                    <dd id="gcia-edit-sst-diligenciado">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha</dt>
                    <dd id="gcia-edit-sst-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Firma</dt>
                    <dd>
                        <div class="revision-signature-box">
                            <img id="gcia-edit-sst-firma" class="revision-signature-img" alt="Firma de SST" hidden>
                            <span id="gcia-edit-sst-firma-empty" class="corp-hint">Sin firma registrada</span>
                        </div>
                    </dd>
                </div>
            </dl>
        </details>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="gcia-edit-fecha_gerencia" class="corp-label">Fecha de revisión <span aria-hidden="true">*</span></label>
                <input id="gcia-edit-fecha_gerencia" type="date" name="fecha_gerencia" class="corp-input" required>
            </div>

            <div class="corp-field">
                <label for="gcia-edit-cumple" class="corp-label">¿Cumple? <span aria-hidden="true">*</span></label>
                <select id="gcia-edit-cumple" name="gerencia_cumple" class="corp-select" required>
                    <option value="">Seleccione</option>
                    <option value="si">Sí</option>
                    <option value="no">No</option>
                </select>
            </div>
        </div>

        <div class="corp-field">
            <label for="gcia-edit-observaciones" class="corp-label">Observaciones <span aria-hidden="true">*</span></label>
            <textarea id="gcia-edit-observaciones" name="observaciones_gerencia" class="corp-textarea" rows="4" required></textarea>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="gcia-edit-autorizado" class="corp-label">Autorizado por <span aria-hidden="true">*</span></label>
                <input id="gcia-edit-autorizado" type="text" name="autorizado_por" class="corp-input" value="{{ auth()->user()->name }}" readonly required>
            </div>

            <div class="corp-field">
                <label for="gcia-edit-fecha_aprobacion" class="corp-label">Fecha de aprobación</label>
                <input id="gcia-edit-fecha_aprobacion" type="date" name="fecha_aprobacion" class="corp-input">
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="gcia-edit-elaborado" class="corp-label">Elaborado por</label>
                <input id="gcia-edit-elaborado" type="text" class="corp-input" readonly>
            </div>

            <div class="corp-field">
                <label for="gcia-edit-aprobado" class="corp-label">Aprobado por</label>
                <input id="gcia-edit-aprobado" type="text" class="corp-input" value="{{ auth()->user()->name }}" readonly>
            </div>
        </div>

        <div class="corp-field">
            <label for="gcia-edit-firma" class="corp-label">Firma del autorizado</label>
            <div class="revision-signature-box">
                <img id="gcia-edit-firma-img" class="revision-signature-img" alt="Firma de gerencia" hidden>
                <span id="gcia-edit-firma-empty" class="corp-hint">Sin firma registrada</span>
            </div>
            <input id="gcia-edit-firma" type="file" name="firma_autorizado" class="corp-input corp-input--file" accept="image/*" data-signature-input data-preview-target="gcia-edit-firma-img" data-empty-target="gcia-edit-firma-empty">
            <p class="corp-hint">Formatos JPG o PNG, máximo 2 MB. Si no adjuntas una nueva firma se conserva la actual.</p>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-gerencia" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Finalizar revisión</button>
        </footer>
    </form>
</dialog>
