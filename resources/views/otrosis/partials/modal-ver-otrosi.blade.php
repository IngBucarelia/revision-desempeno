{{-- MODAL: VER OTROSÍ --}}
<dialog id="modal-ver-otrosi" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-otrosi-title">
    <header class="corp-dialog-header">
        <h1 id="modal-ver-otrosi-title" class="corp-dialog-title">Ficha del otrosí</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-otrosi" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <div class="corp-dialog-body">
        <div class="view-empleado-head">
            <span id="view-otrosi-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">O</span>
            <div class="view-empleado-head-copy">
                <h2 id="view-otrosi-empleado" class="view-empleado-name">—</h2>
                <p id="view-otrosi-subtitle" class="view-empleado-sub">—</p>
                <span class="table-pill table-pill--emerald">Otrosí</span>
            </div>
        </div>

        <div class="profile-sections-grid">
            <article class="profile-group-card">
                <h3 class="profile-group-title">Documento</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>Documento</dt>
                        <dd id="view-otrosi-documento" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Periodo</dt>
                        <dd id="view-otrosi-periodo">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Número de prórroga</dt>
                        <dd id="view-otrosi-prorroga">—</dd>
                    </div>
                    <div id="view-otrosi-revision-row" class="profile-fact-item" hidden>
                        <dt>Revisión de origen</dt>
                        <dd>
                            <a id="view-otrosi-revision-link" href="#" class="table-doc-link">—</a>
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Vigencia</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>Fecha de renovación</dt>
                        <dd id="view-otrosi-renovacion" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Registrado</dt>
                        <dd id="view-otrosi-registrado" class="table-mono">—</dd>
                    </div>
                </dl>
            </article>
        </div>
    </div>

    <footer class="corp-dialog-footer corp-dialog-footer--padded">
        <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-otrosi" data-close-dialog>Cerrar</button>
        <a id="view-otrosi-pdf-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Imprimir PDF</a>
        @if ($showEditButton ?? true)
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        @endif
    </footer>
</dialog>
