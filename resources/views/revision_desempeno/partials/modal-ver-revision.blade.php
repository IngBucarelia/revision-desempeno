{{-- MODAL: VER REVISIÓN DE DESEMPEÑO --}}
<dialog id="modal-ver-revision" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-revision-title">
    <header class="corp-dialog-header">
        <h1 id="modal-ver-revision-title" class="corp-dialog-title">Ficha de revisión de desempeño</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-revision" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <div class="corp-dialog-body">
        <div class="view-empleado-head">
            <span id="view-revision-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">R</span>
            <div class="view-empleado-head-copy">
                <h2 id="view-revision-name" class="view-empleado-name">—</h2>
                <p id="view-revision-subtitle" class="view-empleado-sub">—</p>
                <span id="view-revision-stage" class="table-pill table-pill--slate">—</span>
            </div>
        </div>

        <div class="profile-sections-grid">
            <article class="profile-group-card">
                <h3 class="profile-group-title">Información general</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>Cédula</dt>
                        <dd id="view-revision-cedula" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Cargo</dt>
                        <dd id="view-revision-cargo">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha solicitud</dt>
                        <dd id="view-revision-fecha-solicitud" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha ingreso</dt>
                        <dd class="table-mono contract-date-display">
                            <span id="view-revision-fecha-ingreso">—</span>
                            @if ($canEditContractDates)
                                <button type="button" class="contract-date-edit" data-edit-contract-date="fecha_ingreso" title="Editar fecha" aria-label="Editar fecha de ingreso">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9" />
                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                    </svg>
                                </button>
                                <form class="contract-date-editor" data-contract-date-editor="fecha_ingreso" hidden>
                                    <input type="date" data-contract-date-input aria-label="Nueva fecha de ingreso" required>
                                    <button type="submit" class="corp-btn corp-btn--primary">Guardar</button>
                                    <button type="button" class="corp-btn corp-btn--secondary" data-cancel-contract-date>Cancelar</button>
                                    <span class="contract-date-error" role="alert" aria-live="polite"></span>
                                </form>
                                <span class="contract-date-feedback" data-contract-date-feedback aria-live="polite" hidden></span>
                            @endif
                        </dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Terminación del contrato</dt>
                        <dd class="table-mono contract-date-display">
                            <span id="view-revision-fecha-terminacion">—</span>
                            @if ($canEditContractDates)
                                <button type="button" class="contract-date-edit" data-edit-contract-date="fecha_terminacion" title="Editar fecha" aria-label="Editar fecha de terminación del contrato">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9" />
                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                    </svg>
                                </button>
                                <form class="contract-date-editor" data-contract-date-editor="fecha_terminacion" hidden>
                                    <input type="date" data-contract-date-input aria-label="Nueva fecha de terminación del contrato" required>
                                    <button type="submit" class="corp-btn corp-btn--primary">Guardar</button>
                                    <button type="button" class="corp-btn corp-btn--secondary" data-cancel-contract-date>Cancelar</button>
                                    <span class="contract-date-error" role="alert" aria-live="polite"></span>
                                </form>
                                <span class="contract-date-feedback" data-contract-date-feedback aria-live="polite" hidden></span>
                            @endif
                        </dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Prórrogas</dt>
                        <dd id="view-revision-prorrogas">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha vencimiento</dt>
                        <dd id="view-revision-fecha-vencimiento" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>GH responsable</dt>
                        <dd id="view-revision-gh-responsable">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Jefe responsable</dt>
                        <dd id="view-revision-jefe-responsable">—</dd>
                    </div>
                </dl>
            </article>

            <article id="view-revision-otrosi-card" class="profile-group-card" hidden>
                <h3 class="profile-group-title">Otro sí vinculado</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>ID otro sí</dt>
                        <dd id="view-revision-otrosi-id" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Periodo</dt>
                        <dd id="view-revision-otrosi-periodo">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Prórroga</dt>
                        <dd id="view-revision-otrosi-prorroga">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha renovación</dt>
                        <dd id="view-revision-otrosi-fecha" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Documento</dt>
                        <dd>
                            <button id="view-revision-otrosi-card-link" type="button" class="table-doc-link" data-view-otrosi-from-revision hidden>
                                Ver otro sí vinculado
                            </button>
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Historial disciplinario</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>Faltas disciplinarias</dt>
                        <dd>
                            <span id="view-revision-faltas">0</span>
                            <a data-historial-link="faltas" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                        </dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Llamados de atención</dt>
                        <dd>
                            <span id="view-revision-llamados">0</span>
                            <a data-historial-link="llamados" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                        </dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Sanciones</dt>
                        <dd>
                            <span id="view-revision-sanciones">0</span>
                            <a data-historial-link="sanciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                        </dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Inasistencias</dt>
                        <dd>
                            <span id="view-revision-inasistencias">0</span>
                            <a data-historial-link="inasistencias" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                        </dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Suspensiones</dt>
                        <dd>
                            <span id="view-revision-suspenciones">0</span>
                            <a data-historial-link="suspenciones" href="#" target="_blank" rel="noopener" class="table-doc-link" hidden>Ver</a>
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Gestión Humana</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>¿Cumple?</dt>
                        <dd id="view-revision-gh-cumple">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Diligenciado por</dt>
                        <dd id="view-revision-gh-diligenciado">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha</dt>
                        <dd id="view-revision-gh-fecha" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Firma</dt>
                        <dd>
                            <div class="revision-signature-box">
                                <img id="view-revision-gh-firma" class="revision-signature-img" alt="Firma de Gestión Humana" hidden>
                                <span id="view-revision-gh-firma-empty" class="corp-hint">Sin firma registrada</span>
                            </div>
                        </dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Observaciones</dt>
                        <dd id="view-revision-gh-observaciones" class="revision-text-block">—</dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Evaluación de jefatura</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Labor actual</dt>
                        <dd id="view-revision-jefe-labor" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Labores desempeñadas</dt>
                        <dd id="view-revision-jefe-labores" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Calidad laboral</dt>
                        <dd id="view-revision-jefe-calidad" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Cumplimiento</dt>
                        <dd id="view-revision-jefe-cumplimiento" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Productividad</dt>
                        <dd id="view-revision-jefe-productividad" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Relaciones</dt>
                        <dd id="view-revision-jefe-relaciones" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Otras observaciones</dt>
                        <dd id="view-revision-jefe-otras" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>¿Cumple?</dt>
                        <dd id="view-revision-jefe-cumple">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Diligenciado por</dt>
                        <dd id="view-revision-jefe-diligenciado">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha</dt>
                        <dd id="view-revision-jefe-fecha" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Firma</dt>
                        <dd>
                            <div class="revision-signature-box">
                                <img id="view-revision-jefe-firma" class="revision-signature-img" alt="Firma de jefatura" hidden>
                                <span id="view-revision-jefe-firma-empty" class="corp-hint">Sin firma registrada</span>
                            </div>
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Seguridad y Salud en el Trabajo</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Cumplimiento SG-SST</dt>
                        <dd id="view-revision-sst-cumplimiento" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Hábitos y comportamientos</dt>
                        <dd id="view-revision-sst-habitos" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Mensaje a gerencia</dt>
                        <dd id="view-revision-sst-mensaje" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>¿Cumple?</dt>
                        <dd id="view-revision-sst-cumple">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Diligenciado por</dt>
                        <dd id="view-revision-sst-diligenciado">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha</dt>
                        <dd id="view-revision-sst-fecha" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Firma</dt>
                        <dd>
                            <div class="revision-signature-box">
                                <img id="view-revision-sst-firma" class="revision-signature-img" alt="Firma de SST" hidden>
                                <span id="view-revision-sst-firma-empty" class="corp-hint">Sin firma registrada</span>
                            </div>
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Gerencia</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>Fecha</dt>
                        <dd id="view-revision-gerencia-fecha" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>¿Cumple?</dt>
                        <dd id="view-revision-gerencia-cumple">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Autorizado por</dt>
                        <dd id="view-revision-gerencia-autorizado">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Fecha aprobación</dt>
                        <dd id="view-revision-gerencia-fecha-aprobacion" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item" style="grid-column: 1 / -1;">
                        <dt>Observaciones</dt>
                        <dd id="view-revision-gerencia-observaciones" class="revision-text-block">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Firma</dt>
                        <dd>
                            <div class="revision-signature-box">
                                <img id="view-revision-gerencia-firma" class="revision-signature-img" alt="Firma de gerencia" hidden>
                                <span id="view-revision-gerencia-firma-empty" class="corp-hint">Sin firma registrada</span>
                            </div>
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="profile-group-card">
                <h3 class="profile-group-title">Auditoría</h3>
                <dl class="profile-dl">
                    <div class="profile-fact-item">
                        <dt>Creado</dt>
                        <dd id="view-revision-creado" class="table-mono">—</dd>
                    </div>
                    <div class="profile-fact-item">
                        <dt>Última actualización</dt>
                        <dd id="view-revision-actualizado" class="table-mono">—</dd>
                    </div>
                </dl>
            </article>
        </div>
    </div>

    <footer class="corp-dialog-footer corp-dialog-footer--padded">
        <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-revision" data-close-dialog>Cerrar</button>
        <a id="view-revision-print" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary" hidden>Imprimir PDF</a>
        <button id="view-revision-otrosi" type="button" class="corp-btn corp-btn--secondary" data-view-otrosi-from-revision hidden>Ver otro sí vinculado</button>
        <a id="view-revision-otrosi-pdf" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary" hidden>Imprimir otro sí</a>
        <button id="view-revision-generate-otrosi" type="button" class="corp-btn corp-btn--primary" data-create-otrosi-from-view hidden>
            Generar nuevo otro sí
        </button>
        <button id="view-revision-edit" type="button" class="corp-btn corp-btn--primary" data-view-edit-revision hidden>Editar datos</button>
    </footer>
</dialog>
