<dialog
    id="modal-devolver-revision"
    class="corp-dialog corp-dialog--compact"
    closedby="any"
    aria-labelledby="modal-devolver-revision-title"
>
    <header class="corp-dialog-header">
        <h1 id="modal-devolver-revision-title" class="corp-dialog-title">Devolver revisión a una etapa anterior</h1>
        <button
            type="button"
            class="corp-dialog-close"
            aria-label="Cerrar ventana"
            command="request-close"
            commandfor="modal-devolver-revision"
            data-close-dialog
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-devolver-revision"
        class="corp-dialog-body"
        method="POST"
        action=""
        data-module-form
        aria-labelledby="modal-devolver-revision-title"
    >
        @csrf
        @method('PATCH')

        <input type="hidden" name="revision_id" value="">

        <p id="devolver-revision-resumen" class="corp-confirm-summary">Seleccione una revisión.</p>
        <p id="devolver-revision-etapa-actual" class="corp-hint">Etapa actual: —</p>

        <div class="corp-field">
            <label for="devolver-revision-etapa" class="corp-label">Etapa de destino</label>
            <select id="devolver-revision-etapa" name="etapa" class="corp-select" required>
                <option value="">Seleccione una etapa</option>
            </select>
        </div>

        <p class="corp-confirm-target">
            La revisión volverá a quedar pendiente en la etapa seleccionada. Las firmas y fechas de esa etapa y de las etapas posteriores quedarán habilitadas para un nuevo diligenciamiento.
        </p>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Devolver revisión</button>
        </footer>
    </form>
</dialog>
