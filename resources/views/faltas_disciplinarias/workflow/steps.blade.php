@php
    $steps = [
        ['number' => 1, 'label' => 'Citación y cargos', 'route' => 'faltas_disciplinarias.proceso.citation', 'key' => 'citation'],
        ['number' => 2, 'label' => 'Preparar preguntas', 'route' => 'faltas_disciplinarias.proceso.questionnaire', 'key' => 'questionnaire'],
        ['number' => 3, 'label' => 'Acta de descargos', 'route' => 'faltas_disciplinarias.proceso.hearing', 'key' => 'hearing'],
        ['number' => 4, 'label' => 'Decisión', 'route' => 'faltas_disciplinarias.proceso.decision', 'key' => 'decision'],
    ];
@endphp

<nav class="workflow-steps" aria-label="Etapas del proceso disciplinario">
    @foreach ($steps as $step)
        @if ($step['route'])
            <a
                class="workflow-step {{ $active === $step['key'] ? 'is-active' : '' }}"
                href="{{ route($step['route'], $proceso->id) }}"
            >
                <span class="workflow-step-number">{{ $step['number'] }}</span>
                <strong>{{ $step['label'] }}</strong>
            </a>
        @else
            <span class="workflow-step is-disabled" aria-disabled="true">
                <span class="workflow-step-number">{{ $step['number'] }}</span>
                <strong>{{ $step['label'] }}</strong>
            </span>
        @endif
    @endforeach
</nav>

<div class="workflow-actions" style="justify-content: space-between; margin-top: 0;">
    <a href="{{ route('faltas_disciplinarias.index') }}" class="corp-btn corp-btn--secondary">
        Volver al listado
    </a>
</div>
