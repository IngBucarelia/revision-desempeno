@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createOtrosiErrors = $viewErrors->getBag('create');
    $otrosiDefaults = $autoOpenOtrosiRecord['otrosi_defaults'] ?? [];
    $openOtrosiModal = $autoOpenOtrosiRecord !== null || (
        $createOtrosiErrors->any()
        && old('revision_desempeno_id')
    );
@endphp

<dialog
    id="modal-generar-otrosi"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-generar-otrosi-title"
    @if ($openOtrosiModal) data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-generar-otrosi-title" class="corp-dialog-title">Generar nuevo otro sí</h1>
        <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-generar-otrosi" data-close-dialog>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-generar-otrosi"
        class="corp-dialog-body"
        method="POST"
        action="{{ route('otrosis.store') }}"
        data-module-form
        aria-labelledby="modal-generar-otrosi-title"
    >
        @csrf

        <input
            type="hidden"
            name="revision_desempeno_id"
            value="{{ old('revision_desempeno_id', $otrosiDefaults['revision_desempeno_id'] ?? '') }}"
        >
        <input
            type="hidden"
            name="empleado_id"
            value="{{ old('empleado_id', $otrosiDefaults['empleado_id'] ?? '') }}"
        >

        @if ($createOtrosiErrors->any())
            <div class="corp-dialog-server-errors" role="alert">
                <strong>No se pudo generar el otro sí:</strong>
                <ul>
                    @foreach ($createOtrosiErrors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p id="generar-otrosi-revision" class="corp-hint">
            @if (! empty($otrosiDefaults['revision_desempeno_id']))
                Este documento quedará vinculado a la revisión #{{ $otrosiDefaults['revision_desempeno_id'] }}.
            @else
                Este documento quedará vinculado a la revisión seleccionada.
            @endif
        </p>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="generar-otrosi-empleado" class="corp-label">Empleado</label>
                <input
                    id="generar-otrosi-empleado"
                    type="text"
                    class="corp-input"
                    value="{{ $otrosiDefaults['empleado_nombre'] ?? '' }}"
                    readonly
                >
            </div>

            <div class="corp-field">
                <label for="generar-otrosi-documento" class="corp-label">Documento</label>
                <input
                    id="generar-otrosi-documento"
                    type="text"
                    class="corp-input"
                    value="{{ $otrosiDefaults['empleado_documento'] ?? '' }}"
                    readonly
                >
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="generar-otrosi-periodo" class="corp-label">
                    Periodo de renovación <span aria-hidden="true">*</span>
                </label>
                <input
                    id="generar-otrosi-periodo"
                    type="text"
                    name="periodo"
                    class="corp-input"
                    value="{{ old('periodo', $otrosiDefaults['periodo'] ?? 'Tres (03) meses') }}"
                    maxlength="255"
                    required
                    data-error="generar-otrosi-periodo-error"
                >
                <p id="generar-otrosi-periodo-error" class="corp-field-error">Escribe el periodo de renovación.</p>
            </div>

            <div class="corp-field">
                <label for="generar-otrosi-fecha" class="corp-label">
                    Fecha de renovación <span aria-hidden="true">*</span>
                </label>
                <input
                    id="generar-otrosi-fecha"
                    type="date"
                    name="fecha_renovacion"
                    class="corp-input"
                    value="{{ old('fecha_renovacion', $otrosiDefaults['fecha_renovacion'] ?? '') }}"
                    required
                    data-error="generar-otrosi-fecha-error"
                >
                <p id="generar-otrosi-fecha-error" class="corp-field-error">Selecciona la fecha de renovación.</p>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="generar-otrosi-prorroga" class="corp-label">
                    Número de prórroga <span aria-hidden="true">*</span>
                </label>
                <input
                    id="generar-otrosi-prorroga"
                    type="number"
                    name="numero_prorrogas"
                    class="corp-input"
                    value="{{ old('numero_prorrogas', $otrosiDefaults['numero_prorrogas'] ?? 1) }}"
                    min="1"
                    required
                    data-error="generar-otrosi-prorroga-error"
                >
                <p id="generar-otrosi-prorroga-error" class="corp-field-error">Indica el número de la prórroga.</p>
            </div>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-generar-otrosi" data-close-dialog>
                Cancelar
            </button>
            <button type="submit" class="corp-btn corp-btn--primary">
                Generar y vincular otro sí
            </button>
        </footer>
    </form>
</dialog>
