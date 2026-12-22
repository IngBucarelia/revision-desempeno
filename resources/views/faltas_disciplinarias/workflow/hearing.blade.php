@php
    $stateLabel = \App\Support\DisciplinaryWorkflow::stateLabels()[(int) $proceso->estado] ?? 'Desconocido';
    $canManage = \App\Support\DisciplinaryWorkflow::roleCan(
        (int) (auth()->user()->role_id ?? 0),
        'manage'
    );
    $canAdminEdit = \App\Support\DisciplinaryWorkflow::roleCan(
        (int) (auth()->user()->role_id ?? 0),
        'deactivate'
    );
    $editingFinal = $canAdminEdit && (bool) ($editingFinal ?? false);
    $canEdit = $canManage
        && $cuestionario !== null
        && ((int) $proceso->estado === 2 || $editingFinal);
    $witnesses = old('testigos', $descargo?->testigos ?? []);
    $hearingData = $descargo?->datos_acta ?? [];
    $questions = old('preguntas', $preguntas_snapshot);
    $nameParts = preg_split('/\s+/', trim((string) $proceso->nombre_trabajador)) ?: [];
    $responseInitials = collect($nameParts)
        ->filter()
        ->map(static fn ($part) => strtoupper(substr((string) $part, 0, 1)))
        ->implode('');
    $defaultObject = 'Escuchar en descargos al trabajador respecto de los hechos relacionados con el proceso disciplinario y dejar constancia de sus explicaciones y pruebas.';
@endphp

<x-app-layout title="Acta de descargos | Faltas Disciplinarias" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/disciplinary-workflow.css') }}?v={{ filemtime(public_path('css/disciplinary-workflow.css')) }}">
    @endpush

    <x-appbar section="Procesos Disciplinarios" title="Acta de Descargos" />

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
                    <span class="table-pill table-pill--sky">{{ $stateLabel }}</span>
                </div>

                @include('faltas_disciplinarias.workflow.steps', [
                    'proceso' => $proceso,
                    'active' => 'hearing',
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

            @if (!$cuestionario)
                <section class="workflow-stage-card">
                    <h2>Antes de abrir el acta, prepara las preguntas</h2>
                    <p>
                        El acta toma las preguntas preparadas como base. Las respuestas y cualquier
                        pregunta nueva se registran aquí el día de la diligencia.
                    </p>
                    <div class="workflow-actions" style="justify-content: flex-start;">
                        <a
                            href="{{ route('faltas_disciplinarias.proceso.questionnaire', $proceso->id) }}"
                            class="corp-btn corp-btn--primary"
                        >
                            Preparar preguntas
                        </a>
                    </div>
                </section>
            @else
                @if ($canEdit)
                    <form
                        method="POST"
                        action="{{ $editingFinal
                            ? route('faltas_disciplinarias.proceso.hearing.update', $proceso->id)
                            : route('faltas_disciplinarias.proceso.hearing.draft', $proceso->id) }}"
                        id="disciplinary-hearing-form"
                    >
                        @csrf

                        <section class="workflow-stage-card">
                            <div class="workflow-process-heading">
                                <div>
                                    <h2>Diligencia de descargos</h2>
                                    <p>Registra los datos reales de la reunión. La citación ya fue generada y sus datos quedan conservados.</p>
                                </div>
                                <span class="table-pill table-pill--sky">Acta editable</span>
                            </div>

                            <div class="workflow-form-grid">
                                <div class="corp-field">
                                    <label for="hearing-number" class="corp-label">Número del acta</label>
                                    <input
                                        id="hearing-number"
                                        type="text"
                                        name="numero_acta"
                                        class="corp-input"
                                        value="{{ old('numero_acta', $hearingData['numero'] ?? 'ACTA-' . $proceso->codigo) }}"
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-date" class="corp-label">Fecha de la diligencia <span aria-hidden="true">*</span></label>
                                    <input
                                        id="hearing-date"
                                        type="date"
                                        name="fecha_diligencia"
                                        class="corp-input"
                                        value="{{ old('fecha_diligencia', $hearingData['fecha_diligencia'] ?? $proceso->fecha_citacion) }}"
                                        required
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-start" class="corp-label">Hora de inicio <span aria-hidden="true">*</span></label>
                                    <input
                                        id="hearing-start"
                                        type="time"
                                        name="hora_inicio"
                                        class="corp-input"
                                        value="{{ old('hora_inicio', $hearingData['hora_inicio'] ?? ($proceso->hora_citacion ? substr((string) $proceso->hora_citacion, 0, 5) : '')) }}"
                                        required
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-end" class="corp-label">Hora de cierre</label>
                                    <input
                                        id="hearing-end"
                                        type="time"
                                        name="hora_fin"
                                        class="corp-input"
                                        value="{{ old('hora_fin', $hearingData['hora_fin'] ?? '') }}"
                                    >
                                    <p class="corp-hint">Obligatoria para finalizar el acta.</p>
                                </div>
                                <div class="corp-field is-wide">
                                    <label for="hearing-place" class="corp-label">Lugar <span aria-hidden="true">*</span></label>
                                    <input
                                        id="hearing-place"
                                        type="text"
                                        name="lugar_diligencia"
                                        class="corp-input"
                                        value="{{ old('lugar_diligencia', $hearingData['lugar'] ?? $proceso->lugar_citacion) }}"
                                        required
                                    >
                                </div>
                                <div class="corp-field is-wide">
                                    <label for="hearing-object" class="corp-label">Objeto</label>
                                    <textarea
                                        id="hearing-object"
                                        name="objeto_diligencia"
                                        class="corp-input"
                                        rows="3"
                                    >{{ old('objeto_diligencia', $hearingData['objeto'] ?? $defaultObject) }}</textarea>
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-secretary" class="corp-label">Secretaría del acta</label>
                                    <input
                                        id="hearing-secretary"
                                        type="text"
                                        name="secretario_acta"
                                        class="corp-input"
                                        value="{{ old('secretario_acta', $hearingData['secretario'] ?? 'NANCY ELENA ROMERO NARVAEZ') }}"
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-company" class="corp-label">Acompañamiento <span aria-hidden="true">*</span></label>
                                    <select id="hearing-company" name="acompanamiento" class="corp-select" required>
                                        @foreach (['Sin acompañante', 'Compañero de trabajo', 'Organización sindical', 'Otro'] as $company)
                                            <option value="{{ $company }}" @selected(old('acompanamiento', $hearingData['acompanamiento'] ?? 'Sin acompañante') === $company)>
                                                {{ $company }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-company-name" class="corp-label">Nombre de quien acompaña</label>
                                    <input
                                        id="hearing-company-name"
                                        type="text"
                                        name="acompanante_nombre"
                                        class="corp-input"
                                        value="{{ old('acompanante_nombre', $hearingData['acompanante_nombre'] ?? '') }}"
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="hearing-company-role" class="corp-label">Cargo o condición</label>
                                    <input
                                        id="hearing-company-role"
                                        type="text"
                                        name="acompanante_cargo"
                                        class="corp-input"
                                        value="{{ old('acompanante_cargo', $hearingData['acompanante_cargo'] ?? '') }}"
                                    >
                                </div>
                            </div>
                        </section>

                        <section class="workflow-stage-card">
                            <h2>Datos del trabajador</h2>
                            <div class="workflow-form-grid">
                                <div class="corp-field">
                                    <label for="discharge-address" class="corp-label">Dirección</label>
                                    <input
                                        id="discharge-address"
                                        type="text"
                                        name="direccion_trabajador"
                                        class="corp-input"
                                        value="{{ old('direccion_trabajador', $descargo?->direccion_trabajador ?? $empleado?->detalle?->direccion) }}"
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="discharge-phone" class="corp-label">Teléfono</label>
                                    <input
                                        id="discharge-phone"
                                        type="text"
                                        name="telefono_trabajador"
                                        class="corp-input"
                                        value="{{ old('telefono_trabajador', $descargo?->telefono_trabajador ?? $empleado?->telefono) }}"
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="discharge-labor" class="corp-label">Labor <span aria-hidden="true">*</span></label>
                                    <input
                                        id="discharge-labor"
                                        type="text"
                                        name="labor"
                                        class="corp-input"
                                        value="{{ old('labor', $descargo?->labor ?? $proceso->labor ?? $empleado?->labor) }}"
                                        required
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="discharge-response-id" class="corp-label">Identificador de las respuestas <span aria-hidden="true">*</span></label>
                                    <input
                                        id="discharge-response-id"
                                        type="text"
                                        name="identificador_respuesta"
                                        class="corp-input"
                                        value="{{ old('identificador_respuesta', $hearingData['identificador_respuesta'] ?? $responseInitials) }}"
                                        required
                                    >
                                    <p class="corp-hint">Ejemplo: iniciales del trabajador, que aparecerán antes de cada respuesta.</p>
                                </div>
                            </div>
                        </section>

                        <section class="workflow-stage-card">
                            <div class="workflow-process-heading">
                                <div>
                                    <h2>Preguntas y respuestas de la diligencia</h2>
                                    <p>Las preguntas preparadas se conservan. Puede agregar nuevas preguntas y responderlas en el momento.</p>
                                </div>
                                <span class="table-pill table-pill--emerald">{{ count($questions) }} preparadas / registradas</span>
                            </div>

                            <div id="workflow-hearing-questions">
                                @foreach ($questions as $index => $question)
                                    @php
                                        $questionId = $question['pregunta_id'] ?? $question['id'] ?? null;
                                        $questionText = $question['texto'] ?? $question['pregunta'] ?? '';
                                        $isPrepared = !empty($questionId);
                                        $questionKey = $question['clave'] ?? ($isPrepared ? 'preparada-' . $questionId : 'diligencia-' . ($index + 1));
                                    @endphp
                                    <article class="workflow-question workflow-hearing-question">
                                        <div class="workflow-process-heading" style="align-items: flex-start;">
                                            <h3>
                                                <span class="workflow-question-number">{{ $loop->iteration }}</span>.
                                                <span class="workflow-question-title">{{ $questionText }}</span>
                                            </h3>
                                            @unless ($isPrepared)
                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--delete remove-hearing-question"
                                                    aria-label="Eliminar pregunta agregada durante la diligencia"
                                                >×</button>
                                            @endunless
                                        </div>

                                        <input type="hidden" name="preguntas[{{ $index }}][pregunta_id]" value="{{ $questionId }}">
                                        <input type="hidden" name="preguntas[{{ $index }}][clave]" value="{{ $questionKey }}">

                                        @if ($isPrepared)
                                            <input type="hidden" name="preguntas[{{ $index }}][texto]" value="{{ $questionText }}">
                                        @else
                                            <div class="corp-field" style="margin-bottom: 0.75rem;">
                                                <label class="corp-label">Pregunta agregada durante la diligencia</label>
                                                <textarea
                                                    name="preguntas[{{ $index }}][texto]"
                                                    class="corp-input hearing-question-text"
                                                    rows="2"
                                                    required
                                                >{{ $questionText }}</textarea>
                                            </div>
                                        @endif

                                        <div class="corp-field">
                                            <label class="corp-label">Respuesta del citado</label>
                                            <textarea
                                                name="preguntas[{{ $index }}][respuesta]"
                                                class="corp-input"
                                                rows="4"
                                            >{{ $question['respuesta'] ?? '' }}</textarea>
                                            <p class="corp-hint">Registre la respuesta tal como fue expresada durante la reunión.</p>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            <button type="button" id="add-hearing-question" class="corp-btn corp-btn--secondary">
                                Agregar pregunta durante la diligencia
                            </button>
                        </section>

                        <section class="workflow-stage-card">
                            <h2>Asistentes y testigos</h2>
                            <p>Incluya representantes sindicales, compañeros y demás personas que asistan a la diligencia.</p>
                            <div id="workflow-witnesses">
                                @forelse ($witnesses as $index => $witness)
                                    <div class="workflow-form-grid workflow-witness-row" style="margin-bottom: 0.75rem;">
                                        <div class="corp-field">
                                            <label class="corp-label">Nombre</label>
                                            <input type="text" name="testigos[{{ $index }}][nombre]" class="corp-input" value="{{ $witness['nombre'] ?? '' }}">
                                        </div>
                                        <div class="corp-field">
                                            <label class="corp-label">Cargo o condición</label>
                                            <input type="text" name="testigos[{{ $index }}][cargo]" class="corp-input" value="{{ $witness['cargo'] ?? '' }}">
                                        </div>
                                    </div>
                                @empty
                                    <div class="workflow-form-grid workflow-witness-row" style="margin-bottom: 0.75rem;">
                                        <div class="corp-field">
                                            <label class="corp-label">Nombre</label>
                                            <input type="text" name="testigos[0][nombre]" class="corp-input">
                                        </div>
                                        <div class="corp-field">
                                            <label class="corp-label">Cargo o condición</label>
                                            <input type="text" name="testigos[0][cargo]" class="corp-input">
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                            <button type="button" id="add-workflow-witness" class="corp-btn corp-btn--secondary">
                                Agregar asistente o testigo
                            </button>
                        </section>

                        <section class="workflow-stage-card">
                            <h2>Observaciones, cierre y firmas</h2>
                            <div class="workflow-form-grid">
                                <div class="corp-field is-wide">
                                    <label for="hearing-participant-comments" class="corp-label">Observaciones de los asistentes</label>
                                    <textarea
                                        id="hearing-participant-comments"
                                        name="observaciones_asistentes"
                                        class="corp-input"
                                        rows="4"
                                    >{{ old('observaciones_asistentes', $hearingData['observaciones_asistentes'] ?? '') }}</textarea>
                                </div>
                                <div class="corp-field is-wide">
                                    <label for="discharge-comments" class="corp-label">Comentarios finales / constancia de cierre</label>
                                    <textarea
                                        id="discharge-comments"
                                        name="comentarios"
                                        class="corp-input"
                                        rows="5"
                                    >{{ old('comentarios', $descargo?->comentarios) }}</textarea>
                                    <p class="corp-hint">Obligatorio al finalizar. Si no hay observaciones, indique expresamente “Sin observaciones”.</p>
                                </div>
                                <div class="corp-field is-wide">
                                    <label for="discharge-gh-comments" class="corp-label">Notas internas de Gestión Humana</label>
                                    <textarea
                                        id="discharge-gh-comments"
                                        name="comentarios_gestion_humana"
                                        class="corp-input"
                                        rows="3"
                                    >{{ old('comentarios_gestion_humana', $proceso->comentarios_gestion_humana) }}</textarea>
                                </div>
                                <div class="corp-field">
                                    <label for="discharge-signature" class="corp-label">Nombre del trabajador <span aria-hidden="true">*</span></label>
                                    <input
                                        id="discharge-signature"
                                        type="text"
                                        name="firma_implicado"
                                        class="corp-input"
                                        value="{{ old('firma_implicado', $descargo?->firma_implicado ?? $proceso->nombre_trabajador) }}"
                                        required
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="discharge-responsible" class="corp-label">Responsable de Gestión Humana</label>
                                    <input
                                        id="discharge-responsible"
                                        type="text"
                                        name="firma_responsable"
                                        class="corp-input"
                                        value="{{ old('firma_responsable', $descargo?->firma_responsable ?? 'NANCY ELENA ROMERO NARVAEZ') }}"
                                    >
                                </div>
                                <div class="corp-field is-wide">
                                    <label for="discharge-responsible-role" class="corp-label">Cargo del responsable</label>
                                    <input
                                        id="discharge-responsible-role"
                                        type="text"
                                        name="responsable_cargo"
                                        class="corp-input"
                                        value="{{ old('responsable_cargo', $descargo?->responsable_cargo ?? 'Directora de Gestión Humana') }}"
                                    >
                                </div>
                            </div>

                            <div class="workflow-actions">
                                @if ($editingFinal)
                                    <a
                                        href="{{ route('faltas_disciplinarias.proceso.hearing', $proceso->id) }}"
                                        class="corp-btn corp-btn--secondary"
                                    >
                                        Cancelar edición
                                    </a>
                                    <button type="submit" class="corp-btn corp-btn--primary">
                                        Guardar cambios del acta
                                    </button>
                                @else
                                    <button type="submit" class="corp-btn corp-btn--secondary">Guardar borrador del acta</button>
                                    <button
                                        type="submit"
                                        class="corp-btn corp-btn--primary"
                                        formaction="{{ route('faltas_disciplinarias.proceso.hearing.finalize', $proceso->id) }}"
                                    >
                                        Finalizar acta y pasar a decisión
                                    </button>
                                @endif
                            </div>
                        </section>
                    </form>
                @else
                    <section class="workflow-stage-card">
                        <div class="workflow-process-heading">
                            <div>
                                <h2>Acta registrada</h2>
                                <p>El acta conserva todas las preguntas, sus respuestas y los datos de la diligencia.</p>
                            </div>
                            <span class="table-pill {{ $descargo?->estado === 'finalizado' ? 'table-pill--emerald' : 'table-pill--amber' }}">
                                {{ ucfirst($descargo?->estado ?? 'sin registrar') }}
                            </span>
                        </div>

                        @foreach ($preguntas_snapshot as $item)
                            <article class="workflow-question">
                                <h3>{{ $item['orden'] }}. {{ $item['texto'] }}</h3>
                                <p style="white-space: pre-line; margin: 0;">
                                    <strong>{{ $hearingData['identificador_respuesta'] ?? $responseInitials }}:</strong>
                                    {{ $item['respuesta'] ?? '' }}
                                </p>
                            </article>
                        @endforeach

                        <div class="workflow-actions" style="justify-content: flex-start;">
                            @if ($canAdminEdit && $descargo?->estado === 'finalizado' && (int) $proceso->estado === 3)
                                <a
                                    href="{{ route('faltas_disciplinarias.proceso.hearing', [$proceso->id, 'editar' => 1]) }}"
                                    class="corp-btn corp-btn--secondary"
                                >
                                    Editar acta
                                </a>
                            @endif
                            @if ((int) $proceso->estado === 3)
                                <a href="{{ route('faltas_disciplinarias.proceso.decision', $proceso->id) }}" class="corp-btn corp-btn--primary">
                                    Continuar a la decisión
                                </a>
                            @endif
                        </div>
                    </section>
                @endif

                <section class="workflow-stage-card">
                    <h2>Documento del acta</h2>
                    <div class="workflow-documents">
                        @forelse ($documentos as $documento)
                            <article class="workflow-document">
                                <div>
                                    <strong>Acta de descargos</strong>
                                    <p style="margin: 0.2rem 0 0; color: #64748b;">
                                        {{ $documento->fecha_generacion?->format('d/m/Y H:i') }}
                                        · Documento vigente
                                    </p>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="{{ route('documentos_disciplinarios.show', $documento) }}" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Ver</a>
                                    <a href="{{ route('documentos_disciplinarios.show', ['document' => $documento, 'download' => 1]) }}" class="corp-btn corp-btn--secondary">Descargar</a>
                                </div>
                            </article>
                        @empty
                            <p class="corp-hint">Aún no existe el PDF del acta.</p>
                        @endforelse
                    </div>
                </section>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const questionContainer = document.getElementById('workflow-hearing-questions');
                const addQuestionButton = document.getElementById('add-hearing-question');
                const witnessContainer = document.getElementById('workflow-witnesses');
                const addWitnessButton = document.getElementById('add-workflow-witness');

                const renumberQuestions = () => {
                    if (!questionContainer) return;

                    questionContainer.querySelectorAll('.workflow-hearing-question').forEach((question, index) => {
                        const number = question.querySelector('.workflow-question-number');
                        if (number) number.textContent = index + 1;
                    });
                };

                if (questionContainer && addQuestionButton) {
                    let questionIndex = Array.from(
                        questionContainer.querySelectorAll('input[name^="preguntas["]')
                    ).reduce((highest, input) => {
                        const match = input.name.match(/^preguntas\[(\d+)\]/);
                        return match ? Math.max(highest, Number(match[1]) + 1) : highest;
                    }, 0);

                    addQuestionButton.addEventListener('click', () => {
                        const question = document.createElement('article');
                        const key = `diligencia-${Date.now()}-${questionIndex}`;
                        question.className = 'workflow-question workflow-hearing-question';
                        question.innerHTML = `
                            <div class="workflow-process-heading" style="align-items: flex-start;">
                                <h3>
                                    <span class="workflow-question-number">${questionIndex + 1}</span>.
                                    Pregunta agregada durante la diligencia
                                </h3>
                                <button type="button" class="table-action-btn table-action-btn--delete remove-hearing-question" aria-label="Eliminar pregunta">×</button>
                            </div>
                            <input type="hidden" name="preguntas[${questionIndex}][pregunta_id]" value="">
                            <input type="hidden" name="preguntas[${questionIndex}][clave]" value="${key}">
                            <div class="corp-field" style="margin-bottom: 0.75rem;">
                                <label class="corp-label">Pregunta agregada durante la diligencia</label>
                                <textarea name="preguntas[${questionIndex}][texto]" class="corp-input hearing-question-text" rows="2" required></textarea>
                            </div>
                            <div class="corp-field">
                                <label class="corp-label">Respuesta del citado</label>
                                <textarea name="preguntas[${questionIndex}][respuesta]" class="corp-input" rows="4"></textarea>
                                <p class="corp-hint">Registre la respuesta tal como fue expresada durante la reunión.</p>
                            </div>
                        `;
                        questionContainer.appendChild(question);
                        questionIndex += 1;
                        renumberQuestions();
                        question.querySelector('.hearing-question-text')?.focus();
                    });

                    questionContainer.addEventListener('click', (event) => {
                        const button = event.target.closest('.remove-hearing-question');
                        if (!button) return;

                        button.closest('.workflow-hearing-question')?.remove();
                        renumberQuestions();
                    });
                }

                if (witnessContainer && addWitnessButton) {
                    let witnessIndex = witnessContainer.querySelectorAll('.workflow-witness-row').length;

                    addWitnessButton.addEventListener('click', () => {
                        const row = document.createElement('div');
                        row.className = 'workflow-form-grid workflow-witness-row';
                        row.style.marginBottom = '0.75rem';
                        row.innerHTML = `
                            <div class="corp-field">
                                <label class="corp-label">Nombre</label>
                                <input type="text" name="testigos[${witnessIndex}][nombre]" class="corp-input">
                            </div>
                            <div class="corp-field">
                                <label class="corp-label">Cargo o condición</label>
                                <input type="text" name="testigos[${witnessIndex}][cargo]" class="corp-input">
                            </div>
                        `;
                        witnessContainer.appendChild(row);
                        witnessIndex += 1;
                    });
                }
            });
        </script>
    @endpush

    <x-footer :legacy-styles="false" />
</x-app-layout>
