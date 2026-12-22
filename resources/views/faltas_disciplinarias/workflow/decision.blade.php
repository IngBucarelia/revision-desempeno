@php
    $state = (int) $proceso->estado;
    $stateLabel = \App\Support\DisciplinaryWorkflow::stateLabels()[$state] ?? 'Desconocido';
    $decisionLabel = $proceso->decision_principal
        ? \App\Support\DisciplinaryWorkflow::decisionLabel($proceso->decision_principal)
        : 'Sin decisión';
    $resultLabel = $proceso->resultado_final
        ? \App\Support\DisciplinaryWorkflow::decisionLabel($proceso->resultado_final)
        : 'Pendiente';
    $editingDecision = (bool) ($editingDecision ?? false);
    $canAdminEdit = \App\Support\DisciplinaryWorkflow::roleCan(
        (int) (auth()->user()->role_id ?? 0),
        'deactivate'
    );
    $appealDocument = $appealDocuments->first();
    $appealAttachment = $appealDocument
        ? data_get($appealDocument->metadata, 'appeal_attachment')
        : null;
@endphp

<x-app-layout title="Decisión disciplinaria | Faltas Disciplinarias" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/disciplinary-workflow.css') }}?v={{ filemtime(public_path('css/disciplinary-workflow.css')) }}">
    @endpush

    <x-appbar section="Procesos Disciplinarios" title="Decisión Disciplinaria" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page workflow-process-page">
            <section class="workflow-process-card">
                <div class="workflow-process-heading">
                    <div>
                        <h1>{{ $proceso->nombre_trabajador }}</h1>
                        <p class="workflow-process-meta">
                            Documento {{ $proceso->numero_documento_trabajador }}
                            · Código {{ $proceso->codigo }}
                            · {{ $stateLabel }}
                        </p>
                    </div>
                    <span class="table-pill {{ $state === 6 ? 'table-pill--emerald' : 'table-pill--sky' }}">{{ $stateLabel }}</span>
                </div>

                @include('faltas_disciplinarias.workflow.steps', [
                    'proceso' => $proceso,
                    'active' => 'decision',
                ])
            </section>

            @include('faltas_disciplinarias.workflow.legacy_notice', [
                'proceso' => $proceso,
                'legacyDiagnosis' => $legacyDiagnosis,
            ])

            @if (session('success'))
                <div class="workflow-alert" style="border-color: #86efac; color: #166534; background: #f0fdf4;" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="workflow-alert" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="workflow-alert" role="alert">
                    <strong>Revisa la información:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($state === 3 || ($state === 4 && $editingDecision))
                <section class="workflow-stage-card">
                    <h2>{{ $editingDecision ? 'Editar primera decisión' : 'Registrar primera decisión' }}</h2>
                    <p>{{ $editingDecision
                        ? 'Corrige los fundamentos y datos de la decisión. La medida principal no cambia.'
                        : 'Selecciona una decisión principal. Las medidas complementarias no sustituyen el resultado principal.' }}</p>

                    <form
                        method="POST"
                        action="{{ $editingDecision
                            ? route('faltas_disciplinarias.proceso.decision.update', $proceso->id)
                            : route('faltas_disciplinarias.proceso.decision.store', $proceso->id) }}"
                    >
                        @csrf

                        <fieldset style="border: 0; padding: 0; margin: 0;">
                            <legend class="corp-label">Decisión principal <span aria-hidden="true">*</span></legend>
                            @if ($editingDecision)
                                <div class="corp-input">{{ $decisionLabel }}</div>
                            @else
                                <div style="display: grid; gap: 0.65rem;">
                                    @foreach ($decisionDefinitions as $key => $definition)
                                        <label
                                            class="workflow-question"
                                            style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer; margin-bottom: 0;"
                                        >
                                            <input
                                                type="radio"
                                                name="decision_principal"
                                                value="{{ $key }}"
                                                data-terminal="{{ $definition['terminal'] ? '1' : '0' }}"
                                                @checked(old('decision_principal') === $key)
                                                required
                                            >
                                            <span>
                                                <strong>{{ $definition['label'] }}</strong><br>
                                                <small style="color: #64748b;">
                                                    {{ $definition['terminal'] ? 'Finaliza inmediatamente el proceso.' : 'Abre el período de apelación.' }}
                                                </small>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </fieldset>

                        <div class="workflow-form-grid" style="margin-top: 1rem;">
                            <div class="corp-field">
                                <label for="decision-date" class="corp-label">Fecha de decisión</label>
                                <input
                                    id="decision-date"
                                    type="date"
                                    name="fecha_decision"
                                    class="corp-input"
                                    value="{{ old('fecha_decision', $proceso->fecha_primera_decision?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                                >
                            </div>
                            <div class="corp-field">
                                <label class="corp-label">Medida complementaria</label>
                                <label style="display: flex; align-items: center; gap: 0.5rem; min-height: 42px;">
                                    <input type="checkbox" name="compromiso" value="1" @checked(old('compromiso', (bool) $proceso->compromiso))>
                                    Compromiso de mejora
                                </label>
                            </div>
                            <div class="corp-field is-wide" id="decision-close-reason" hidden>
                                <label for="decision-close-reason-text" class="corp-label">Motivo del cierre <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="decision-close-reason-text"
                                    name="motivo_cierre"
                                    class="corp-input"
                                    rows="3"
                                >{{ old('motivo_cierre') }}</textarea>
                            </div>
                            <div class="corp-field is-wide" id="decision-attention-extra">
                                <label style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="checkbox" name="llamado_atencion" value="1" @checked(old('llamado_atencion', (bool) $proceso->llamado_atencion))>
                                    Incluir llamado de atención como medida complementaria
                                </label>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="decision-comments" class="corp-label">Fundamentos de Gestión Humana <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="decision-comments"
                                    name="comentarios_gestion_humana"
                                    class="corp-input"
                                    rows="5"
                                    required
                                >{{ old('comentarios_gestion_humana', $proceso->comentarios_gestion_humana) }}</textarea>
                            </div>
                        </div>

                        @unless ($editingDecision)
                            <div class="workflow-alert" style="margin-top: 1rem;">
                                Si seleccionas solamente <strong>Llamado de atención</strong> o
                                <strong>Cerrar sin sanción</strong>, el proceso se finalizará inmediatamente.
                            </div>
                        @endunless

                        <div class="workflow-actions">
                            @if ($editingDecision)
                                <a href="{{ route('faltas_disciplinarias.proceso.decision', $proceso->id) }}" class="corp-btn corp-btn--secondary">
                                    Cancelar
                                </a>
                                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
                            @else
                                <button type="submit" class="corp-btn corp-btn--primary">Registrar primera decisión</button>
                            @endif
                        </div>
                    </form>
                </section>
            @elseif ($state === 4)
                <section class="workflow-stage-card">
                    <h2>Primera decisión registrada</h2>
                    <p>La decisión quedó pendiente de confirmación de apelación.</p>

                    <div class="workflow-form-grid">
                        <div class="corp-field">
                            <span class="corp-label">Decisión</span>
                            <div class="corp-input">{{ $decisionLabel }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Fecha límite de apelación</span>
                            <div class="corp-input">{{ $proceso->fecha_limite_apelacion?->format('d/m/Y') ?? 'Por confirmar' }}</div>
                        </div>
                        <div class="corp-field is-wide">
                            <span class="corp-label">Fundamentos</span>
                            <div class="corp-input" style="white-space: pre-line;">{{ $proceso->comentarios_gestion_humana ?: '—' }}</div>
                        </div>
                    </div>

                    <div class="workflow-actions">
                        @if ($canAdminEdit)
                            <a
                                href="{{ route('faltas_disciplinarias.proceso.decision', [$proceso->id, 'editar' => 1]) }}"
                                class="corp-btn corp-btn--secondary"
                            >
                                Editar primera decisión
                            </a>
                        @endif
                    </div>
                </section>

                <section class="workflow-stage-card">
                    <h2>¿El trabajador apeló?</h2>
                    <div class="workflow-form-grid">
                        <form method="POST" action="{{ route('faltas_disciplinarias.proceso.appeal.no', $proceso->id) }}">
                            @csrf
                            <div class="corp-field">
                                <label for="no-appeal-date" class="corp-label">Fecha de confirmación</label>
                                <input
                                    id="no-appeal-date"
                                    type="date"
                                    name="fecha_confirmacion"
                                    class="corp-input"
                                    value="{{ now()->format('Y-m-d') }}"
                                >
                            </div>
                            <div class="corp-field">
                                <label for="no-appeal-comments" class="corp-label">Observaciones</label>
                                <textarea id="no-appeal-comments" name="comentarios" class="corp-input" rows="3"></textarea>
                            </div>
                            <div class="workflow-actions" style="justify-content: flex-start;">
                                <button type="submit" class="corp-btn corp-btn--primary">Confirmar que no apeló</button>
                            </div>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('faltas_disciplinarias.proceso.appeal.store', $proceso->id) }}"
                            enctype="multipart/form-data"
                        >
                            @csrf
                            <div class="corp-field">
                                <label for="appeal-date" class="corp-label">Fecha de apelación <span aria-hidden="true">*</span></label>
                                <input
                                    id="appeal-date"
                                    type="date"
                                    name="fecha_apelacion"
                                    class="corp-input"
                                    value="{{ now()->format('Y-m-d') }}"
                                    required
                                >
                            </div>
                            <div class="corp-field">
                                <label for="appeal-comment" class="corp-label">Observaciones de la apelación</label>
                                <textarea
                                    id="appeal-comment"
                                    name="comentario_apelacion"
                                    class="corp-input"
                                    rows="4"
                                    placeholder="Opcional si adjuntas el documento presentado por el trabajador."
                                ></textarea>
                            </div>
                            <div class="corp-field">
                                <label for="appeal-file" class="corp-label">Adjuntar apelación</label>
                                <input
                                    id="appeal-file"
                                    type="file"
                                    name="archivo_apelacion"
                                    class="corp-input"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                >
                                <p class="corp-hint">Adjunta el PDF o una fotografía de la apelación física. Máximo 10 MB.</p>
                            </div>
                            <div class="workflow-actions" style="justify-content: flex-start;">
                                <button type="submit" class="corp-btn corp-btn--primary">Registrar apelación adjunta</button>
                            </div>
                        </form>
                    </div>
                </section>
            @elseif ($state === 5)
                <section class="workflow-stage-card">
                    <h2>Apelación recibida</h2>
                    <div class="workflow-form-grid">
                        <div class="corp-field">
                            <span class="corp-label">Fecha</span>
                            <div class="corp-input">{{ $proceso->fecha_apelacion?->format('d/m/Y H:i') ?? '—' }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Primera decisión</span>
                            <div class="corp-input">{{ $decisionLabel }}</div>
                        </div>
                        <div class="corp-field is-wide">
                            <span class="corp-label">Argumentos</span>
                            <div class="corp-input" style="white-space: pre-line;">{{ $proceso->comentario_apelacion }}</div>
                        </div>
                    </div>
                    @if (is_array($appealAttachment))
                        <div class="workflow-actions" style="justify-content: flex-start;">
                            <a
                                href="{{ route('faltas_disciplinarias.proceso.appeal.attachment', $proceso->id) }}"
                                target="_blank"
                                rel="noopener"
                                class="corp-btn corp-btn--secondary"
                            >
                                Ver apelación adjunta
                            </a>
                            <a
                                href="{{ route('faltas_disciplinarias.proceso.appeal.attachment', [$proceso->id, 'download' => 1]) }}"
                                class="corp-btn corp-btn--secondary"
                            >
                                Descargar apelación
                            </a>
                        </div>
                    @endif
                </section>

                <section class="workflow-stage-card">
                    <h2>Responder apelación</h2>
                    <form method="POST" action="{{ route('faltas_disciplinarias.proceso.appeal.resolve', $proceso->id) }}">
                        @csrf

                        <div class="workflow-form-grid">
                            <div class="corp-field is-wide">
                                <span class="corp-label">Resultado de la revisión <span aria-hidden="true">*</span></span>
                                @foreach ($appealDefinitions as $key => $definition)
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0.45rem 0;">
                                        <input
                                            type="radio"
                                            name="resolucion_apelacion"
                                            value="{{ $key }}"
                                            data-requires-decision="{{ $definition['requires_final_decision'] ? '1' : '0' }}"
                                            required
                                        >
                                        {{ $definition['label'] }}
                                    </label>
                                @endforeach
                            </div>

                            <div class="corp-field is-wide" id="appeal-final-decision" hidden>
                                <label for="appeal-final-decision-value" class="corp-label">Nueva decisión final <span aria-hidden="true">*</span></label>
                                <select id="appeal-final-decision-value" name="decision_final" class="corp-select">
                                    <option value="">Seleccione</option>
                                    @foreach ($decisionDefinitions as $key => $definition)
                                        <option value="{{ $key }}">{{ $definition['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="corp-field">
                                <label for="appeal-response-date" class="corp-label">Fecha de respuesta</label>
                                <input
                                    id="appeal-response-date"
                                    type="date"
                                    name="fecha_respuesta"
                                    class="corp-input"
                                    value="{{ now()->format('Y-m-d') }}"
                                >
                            </div>

                            <div class="corp-field is-wide">
                                <label for="appeal-response" class="corp-label">Respuesta definitiva <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="appeal-response"
                                    name="respuesta_apelacion"
                                    class="corp-input"
                                    rows="5"
                                    required
                                ></textarea>
                            </div>
                        </div>

                        <div class="workflow-actions">
                            <button type="submit" class="corp-btn corp-btn--primary">Registrar respuesta y finalizar</button>
                        </div>
                    </form>
                </section>
            @elseif ($state === 6)
                <section class="workflow-stage-card">
                    <h2>Proceso finalizado</h2>
                    <div class="workflow-form-grid">
                        <div class="corp-field">
                            <span class="corp-label">Primera decisión</span>
                            <div class="corp-input">{{ $decisionLabel }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Resultado final</span>
                            <div class="corp-input">{{ $resultLabel }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Fecha final</span>
                            <div class="corp-input">{{ $proceso->fecha_decision_final?->format('d/m/Y H:i') ?? '—' }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Apelación</span>
                            <div class="corp-input">
                                @if ((int) $proceso->apelo === 1)
                                    Sí, respondida
                                @elseif ((int) $proceso->apelo === 0)
                                    No apeló
                                @else
                                    No aplicó
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="workflow-actions">
                        @if (is_array($appealAttachment))
                            <a
                                href="{{ route('faltas_disciplinarias.proceso.appeal.attachment', $proceso->id) }}"
                                target="_blank"
                                rel="noopener"
                                class="corp-btn corp-btn--secondary"
                            >
                                Ver apelación adjunta
                            </a>
                        @endif
                        @if ($proceso->resultado_final === 'attention_call')
                            <a
                                href="{{ route('llamados_atencion.index', ['search' => $proceso->numero_documento_trabajador]) }}"
                                class="corp-btn corp-btn--secondary"
                            >
                                Ver llamados del trabajador
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            <section class="workflow-stage-card">
                <h2>Documentos de decisión</h2>

                @foreach ([
                    'Primera decisión' => $decisionDocuments,
                    'Apelación' => $appealDocuments,
                    'Decisión final' => $finalDocuments,
                ] as $groupLabel => $documents)
                    <h3 style="margin: 1rem 0 0.45rem; color: #164b2c; font-size: 1rem;">{{ $groupLabel }}</h3>
                    <div class="workflow-documents">
                        @forelse ($documents as $documento)
                            <article class="workflow-document">
                                <div>
                                    <strong>{{ $groupLabel }}</strong>
                                    <p style="margin: 0.2rem 0 0; color: #64748b;">
                                        {{ $documento->fecha_generacion?->format('d/m/Y H:i') }}
                                        · Documento vigente
                                    </p>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a
                                        href="{{ route('documentos_disciplinarios.show', $documento) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="corp-btn corp-btn--secondary"
                                    >Ver</a>
                                    <a
                                        href="{{ route('documentos_disciplinarios.show', ['document' => $documento, 'download' => 1]) }}"
                                        class="corp-btn corp-btn--secondary"
                                    >Descargar</a>
                                </div>
                            </article>
                        @empty
                            <p class="corp-hint">Aún no existe documento para esta etapa.</p>
                        @endforelse
                    </div>
                @endforeach
            </section>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const decisionRadios = document.querySelectorAll('input[name="decision_principal"]');
                const closeReason = document.getElementById('decision-close-reason');
                const closeReasonInput = document.getElementById('decision-close-reason-text');
                const attentionExtra = document.getElementById('decision-attention-extra');

                const syncDecisionFields = () => {
                    const selected = document.querySelector('input[name="decision_principal"]:checked');
                    const isTerminal = selected?.dataset.terminal === '1';
                    const isAttention = selected?.value === 'attention_call';
                    const isClose = selected?.value === 'close_without_sanction';

                    if (closeReason) closeReason.hidden = !isTerminal;
                    if (closeReasonInput) closeReasonInput.required = Boolean(isTerminal);
                    if (attentionExtra) {
                        attentionExtra.hidden = Boolean(isAttention || isClose);

                        if (isAttention || isClose) {
                            const attentionInput = attentionExtra.querySelector('input[type="checkbox"]');
                            if (attentionInput) attentionInput.checked = false;
                        }
                    }
                };

                decisionRadios.forEach((radio) => radio.addEventListener('change', syncDecisionFields));
                syncDecisionFields();

                const resolutionRadios = document.querySelectorAll('input[name="resolucion_apelacion"]');
                const finalDecision = document.getElementById('appeal-final-decision');
                const finalDecisionInput = document.getElementById('appeal-final-decision-value');

                const syncResolutionFields = () => {
                    const selected = document.querySelector('input[name="resolucion_apelacion"]:checked');
                    const required = selected?.dataset.requiresDecision === '1';

                    if (finalDecision) finalDecision.hidden = !required;
                    if (finalDecisionInput) finalDecisionInput.required = Boolean(required);
                };

                resolutionRadios.forEach((radio) => radio.addEventListener('change', syncResolutionFields));
                syncResolutionFields();
            });
        </script>
    @endpush

    <x-footer :legacy-styles="false" />
</x-app-layout>
