{{-- MODAL: EDITAR REVISIÓN - GESTIÓN HUMANA --}}
<dialog
    id="modal-editar-gh"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-editar-gh-title"
    @if ($autoOpenStage === 'gh') data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-editar-gh-title" class="corp-dialog-title">Revisar desempeño · Gestión Humana</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-gh" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-editar-gh"
        class="corp-dialog-body"
        method="POST"
        action="#"
        data-action-template="{{ route('revision_desempeno.update.gh', '__ID__') }}"
        enctype="multipart/form-data"
        data-module-form
        aria-labelledby="modal-editar-gh-title"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal_stage" value="gh">
        <input type="hidden" name="_revision_id" value="">

        @if ($autoOpenStage === 'gh' && $errors->any())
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
            <span id="gh-edit-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">R</span>
            <div class="view-empleado-head-copy">
                <h2 id="gh-edit-name" class="view-empleado-name">—</h2>
                <p id="gh-edit-subtitle" class="view-empleado-sub">—</p>
                <span class="table-pill table-pill--sky">Gestión Humana</span>
            </div>
        </div>

        <dl class="profile-dl">
            <div class="profile-fact-item">
                <dt>Cargo</dt>
                <dd id="gh-edit-cargo">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha solicitud</dt>
                <dd id="gh-edit-fecha-solicitud" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Fecha ingreso</dt>
                <dd id="gh-edit-fecha-ingreso" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Terminación del contrato</dt>
                <dd id="gh-edit-fecha-terminacion" class="table-mono">—</dd>
            </div>
            <div class="profile-fact-item">
                <dt>Responsable</dt>
                <dd id="gh-edit-responsable">—</dd>
            </div>
        </dl>

        <div id="gh-edit-gestacion-alert" class="corp-note" role="status" hidden>
            <strong>Gestación activa registrada.</strong>
            <span id="gh-edit-gestacion-detail">—</span>
        </div>

        <article class="profile-group-card">
            <h3 class="profile-group-title">Historial disciplinario</h3>
            <dl class="profile-dl">
                <div class="profile-fact-item">
                    <dt>Faltas disciplinarias</dt>
                    <dd>
                        <input type="number" name="faltas_disciplinarias" class="corp-input" value="0" readonly data-historial-field="faltas">
                        <a data-historial-link="faltas" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                    </dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Llamados de atención</dt>
                    <dd>
                        <input type="number" name="llamados_atencion" class="corp-input" value="0" readonly data-historial-field="llamados">
                        <a data-historial-link="llamados" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                    </dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Sanciones</dt>
                    <dd>
                        <input type="number" name="sanciones" class="corp-input" value="0" readonly data-historial-field="sanciones">
                        <a data-historial-link="sanciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                    </dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Inasistencias</dt>
                    <dd>
                        <input type="number" name="inasistencias" class="corp-input" value="0" readonly data-historial-field="inasistencias">
                        <a data-historial-link="inasistencias" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                    </dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Suspensiones</dt>
                    <dd>
                        <input type="number" name="suspenciones" class="corp-input" value="0" readonly data-historial-field="suspenciones">
                        <a data-historial-link="suspenciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                    </dd>
                </div>
            </dl>
        </article>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="gh-edit-cumple" class="corp-label">¿Cumple con Gestión Humana? <span aria-hidden="true">*</span></label>
                <select id="gh-edit-cumple" name="gh_cumple" class="corp-select" required>
                    <option value="">Seleccione</option>
                    <option value="1">Sí cumple</option>
                    <option value="0">No cumple</option>
                </select>
            </div>

            <div class="corp-field">
                <label for="gh-edit-fecha" class="corp-label">Fecha de diligenciamiento <span aria-hidden="true">*</span></label>
                <input id="gh-edit-fecha" type="date" name="gh_fecha" class="corp-input" required>
            </div>
        </div>

        <div class="corp-field">
            <label for="gh-edit-observaciones" class="corp-label">Observaciones</label>
            <textarea id="gh-edit-observaciones" name="observaciones_gh" class="corp-textarea" rows="4" placeholder="Observaciones de Gestión Humana"></textarea>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="gh-edit-diligenciado" class="corp-label">Diligenciado por <span aria-hidden="true">*</span></label>
                <input id="gh-edit-diligenciado" type="text" name="gh_diligenciado_por" class="corp-input" value="{{ auth()->user()->name }}" readonly required>
            </div>

            <div class="corp-field">
                <label for="gh-edit-firma" class="corp-label">Firma</label>
                <div class="revision-signature-box">
                    <img id="gh-edit-firma-img" class="revision-signature-img" alt="Firma de Gestión Humana" hidden>
                    <span id="gh-edit-firma-empty" class="corp-hint">Sin firma registrada</span>
                </div>
                <input id="gh-edit-firma" type="file" name="gh_firma" class="corp-input corp-input--file" accept="image/*" data-signature-input data-preview-target="gh-edit-firma-img" data-empty-target="gh-edit-firma-empty">
                <p class="corp-hint">Formatos JPG o PNG, máximo 2 MB. Si no adjuntas una nueva firma se conserva la actual.</p>
                <input type="hidden" name="gh_firma_actual" id="gh-edit-firma-actual" value="">
            </div>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-gh" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Guardar y enviar a jefatura</button>
        </footer>
    </form>
</dialog>
