@php
    $correctionRevisionId = old('_correction_revision_id');
@endphp

<dialog
    id="modal-corregir-jefe"
    class="corp-dialog corp-dialog--wide"
    closedby="any"
    aria-labelledby="modal-corregir-jefe-title"
    @if ($assignmentCorrectionErrors->any()) data-auto-open="true" @endif
>
    <header class="corp-dialog-header">
        <h1 id="modal-corregir-jefe-title" class="corp-dialog-title">Corregir responsables</h1>
        <button
            type="button"
            class="corp-dialog-close"
            aria-label="Cerrar ventana"
            command="request-close"
            commandfor="modal-corregir-jefe"
            data-close-dialog
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </header>

    <form
        id="form-corregir-jefe"
        class="corp-dialog-body"
        method="POST"
        action="{{ $correctionRevisionId ? route('revision_desempeno.update.responsables', $correctionRevisionId) : '#' }}"
        data-action-template="{{ route('revision_desempeno.update.responsables', '__ID__') }}"
        data-module-form
        aria-labelledby="modal-corregir-jefe-title"
    >
        @csrf
        @method('PATCH')
        <input type="hidden" name="_correction_revision_id" value="{{ $correctionRevisionId }}">

        @if ($assignmentCorrectionErrors->any())
            <div class="corp-dialog-server-errors" role="alert">
                <strong>No se pudieron corregir los responsables:</strong>
                <ul>
                    @foreach ($assignmentCorrectionErrors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p id="corregir-jefe-resumen" class="corp-confirm-summary">Seleccione una revisión.</p>
        <p class="corp-hint">Solo puedes cambiar responsables de áreas que aún no hayan diligenciado su evaluación.</p>

        <div class="corp-field">
            <label for="corregir-gh-actual" class="corp-label">Gestión Humana actual</label>
            <input id="corregir-gh-actual" type="text" class="corp-input" readonly>
        </div>

        <div class="corp-field">
            <label for="corregir-gh-nuevo" class="corp-label">Gestión Humana responsable</label>
            <select
                id="corregir-gh-nuevo"
                name="asignado_gh"
                class="corp-select"
                data-responsable-gh
                @disabled((int) (auth()->user()->role_id ?? 0) === 7)
            >
                <option value="">Seleccione responsable GH</option>
                @foreach ($empleadosGestionHumana as $empleadoGh)
                    <option
                        value="{{ $empleadoGh->id }}"
                        @selected((string) old('asignado_gh') === (string) $empleadoGh->id)
                    >
                        {{ $empleadoGh->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="corregir-jefe-actual" class="corp-label">Jefe actual</label>
                <input id="corregir-jefe-actual" type="text" class="corp-input" readonly>
            </div>
            <div class="corp-field">
                <label for="corregir-jefe-nuevo" class="corp-label">Jefe responsable</label>
                <select id="corregir-jefe-nuevo" name="jefe_responsable" class="corp-select" data-responsable-jefe>
                    <option value="">Seleccione un jefe</option>
                    @foreach ($jefesResponsables as $jefeResponsable)
                        <option
                            value="{{ $jefeResponsable->id }}"
                            @selected((string) old('jefe_responsable') === (string) $jefeResponsable->id)
                        >
                            {{ $jefeResponsable->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="corp-form-row">
            <div class="corp-field">
                <label for="corregir-sst-actual" class="corp-label">SST actual</label>
                <input id="corregir-sst-actual" type="text" class="corp-input" readonly>
            </div>
            <div class="corp-field">
                <label for="corregir-sst-nuevo" class="corp-label">Responsable SST</label>
                <select id="corregir-sst-nuevo" name="asignado_sst" class="corp-select" data-responsable-sst>
                    <option value="">Seleccione responsable SST</option>
                    @foreach ($empleadosSst as $empleadoSst)
                        <option
                            value="{{ $empleadoSst->id }}"
                            @selected((string) old('asignado_sst') === (string) $empleadoSst->id)
                        >
                            {{ $empleadoSst->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="corp-field">
            <label for="corregir-jefe-motivo" class="corp-label">Motivo de la corrección <span aria-hidden="true">*</span></label>
            <textarea
                id="corregir-jefe-motivo"
                name="motivo_cambio"
                class="corp-textarea"
                rows="3"
                maxlength="500"
                placeholder="Indica por qué se corrigieron los responsables."
                required
            >{{ old('motivo_cambio') }}</textarea>
        </div>

        <footer class="corp-dialog-footer">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-corregir-jefe" data-close-dialog>Cancelar</button>
            <button type="submit" class="corp-btn corp-btn--primary">Guardar corrección</button>
        </footer>
    </form>
</dialog>
