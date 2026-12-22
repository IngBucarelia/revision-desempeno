@php
    $stateLabel = \App\Support\DisciplinaryWorkflow::stateLabels()[(int) $proceso->estado] ?? 'Desconocido';
    $canEdit = $cuestionario
        && (int) $proceso->estado === 2
        && !$proceso->descargoDetalles;
@endphp

<x-app-layout title="Preparar preguntas | Faltas Disciplinarias" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/disciplinary-workflow.css') }}?v={{ filemtime(public_path('css/disciplinary-workflow.css')) }}">
    @endpush

    <x-appbar section="Procesos Disciplinarios" title="Preguntas de la Audiencia" />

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
                    'active' => 'questionnaire',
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
                    <h2>Iniciar las preguntas de la audiencia</h2>
                    <p>Las preguntas de esta audiencia no están disponibles para preparación en el estado actual del proceso.</p>
                </section>
            @else
                <section class="workflow-stage-card">
                    <div class="workflow-process-heading">
                        <div>
                            <h2>Preguntas para la audiencia</h2>
                            <p>
                                Escribe o corrige las preguntas que se usarán en el acta.
                                Las respuestas se diligencian únicamente durante la audiencia.
                            </p>
                        </div>
                        <span class="table-pill {{ $cuestionario->estado === 'cerrado' ? 'table-pill--emerald' : 'table-pill--amber' }}">
                            {{ $cuestionario->estado === 'cerrado' ? 'Lista para el acta' : 'En preparación' }}
                        </span>
                    </div>

                    @if ($proceso->descargoDetalles)
                        <div class="workflow-alert" style="margin: 1rem 0 0;">
                            El acta ya fue iniciada. Las nuevas preguntas deben agregarse directamente durante la diligencia.
                        </div>
                    @endif
                </section>

                @if ($canEdit)
                    <section class="workflow-stage-card">
                        <h2>Agregar pregunta</h2>
                        <form
                            method="POST"
                            action="{{ route('faltas_disciplinarias.proceso.questionnaire.questions', [$proceso->id, $cuestionario->id]) }}"
                        >
                            @csrf
                            <div class="corp-field">
                                <label for="question-text" class="corp-label">Pregunta <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="question-text"
                                    name="pregunta"
                                    class="corp-input"
                                    rows="2"
                                    required
                                    autofocus
                                >{{ old('pregunta') }}</textarea>
                            </div>
                            <div class="workflow-actions">
                                <button type="submit" class="corp-btn corp-btn--secondary">Agregar pregunta</button>
                            </div>
                        </form>
                    </section>
                @endif

                <section class="workflow-stage-card">
                    <div class="workflow-process-heading">
                        <div>
                            <h2>Preguntas preparadas</h2>
                            <p>{{ $cuestionario->preguntas->count() }} pregunta(s) registrada(s).</p>
                        </div>
                    </div>

                    @if ($cuestionario->preguntas->isEmpty())
                        <p class="corp-hint">Agrega la primera pregunta para continuar.</p>
                    @else
                        @foreach ($cuestionario->preguntas as $pregunta)
                            <article class="workflow-question">
                                @if ($canEdit)
                                    <form
                                        method="POST"
                                        action="{{ route('faltas_disciplinarias.proceso.questionnaire.questions.update', [$proceso->id, $cuestionario->id, $pregunta->id]) }}"
                                    >
                                        @csrf
                                        <div class="workflow-process-heading" style="align-items: flex-start;">
                                            <div class="corp-field" style="flex: 1; min-width: 0;">
                                                <label class="corp-label">Pregunta {{ $pregunta->orden }}</label>
                                                <textarea
                                                    name="pregunta"
                                                    class="corp-input"
                                                    rows="2"
                                                    required
                                                >{{ $pregunta->pregunta }}</textarea>
                                            </div>
                                            <div class="workflow-icon-actions">
                                                <button
                                                    type="submit"
                                                    class="workflow-icon-button"
                                                    title="Guardar cambios"
                                                    data-tooltip="Guardar cambios"
                                                    aria-label="Guardar pregunta {{ $pregunta->orden }}"
                                                >
                                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M5 4h12l2 2v14H5z"></path>
                                                        <path d="M8 4v6h8V4M8 20v-6h8v6"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    </form>

                                @else
                                    <h3>{{ $pregunta->orden }}. {{ $pregunta->pregunta }}</h3>
                                @endif
                            </article>
                        @endforeach
                    @endif

                    @if (!$cuestionario->preguntas->isEmpty() && (int) $proceso->estado === 2)
                        <div class="workflow-actions">
                            @if ($cuestionario->estado === 'cerrado')
                                <a
                                    href="{{ route('faltas_disciplinarias.proceso.hearing', $proceso->id) }}"
                                    class="corp-btn corp-btn--primary"
                                >
                                    Ir al acta de descargos
                                </a>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('faltas_disciplinarias.proceso.questionnaire.close', [$proceso->id, $cuestionario->id]) }}"
                                >
                                    @csrf
                                    <button type="submit" class="corp-btn corp-btn--primary">
                                        Guardar preguntas e ir al acta
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>

    <x-footer :legacy-styles="false" />
</x-app-layout>
