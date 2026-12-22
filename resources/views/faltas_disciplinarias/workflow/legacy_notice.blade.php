@if ($legacyDiagnosis['is_legacy'] ?? false)
    <div class="workflow-alert" role="status">
        <strong>Registro histórico detectado.</strong>
        <p style="margin: 0.35rem 0;">
            {{ $legacyDiagnosis['description'] ?? 'Este registro usa el formato anterior.' }}
        </p>

        @if (!empty($legacyDiagnosis['issues']))
            <ul style="margin-bottom: 0.65rem;">
                @foreach ($legacyDiagnosis['issues'] as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ul>
        @endif

        @if (
            ($legacyDiagnosis['can_apply'] ?? false)
            && \App\Support\DisciplinaryWorkflow::roleCan(
                (int) (auth()->user()->role_id ?? 0),
                'manage'
            )
        )
            <form method="POST" action="{{ route('faltas_disciplinarias.proceso.normalize', $proceso->id) }}">
                @csrf
                <input type="hidden" name="confirmar" value="1">
                <button
                    type="submit"
                    class="corp-btn corp-btn--secondary"
                    onclick="return confirm('¿Confirmas la normalización controlada de este registro?')"
                >
                    Normalizar solo este registro
                </button>
            </form>
        @endif
    </div>
@endif
