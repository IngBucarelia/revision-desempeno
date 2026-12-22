@extends('faltas_disciplinarias.pdf.layout')

@section('pdf_title', 'Primera decisión disciplinaria')

@section('pdf_content')
    @php
        $decisionLabel = \App\Support\DisciplinaryWorkflow::decisionLabel($proceso->decision_principal);
        $closesImmediately = \App\Support\DisciplinaryWorkflow::closesImmediately($proceso->decision_principal);
    @endphp

    <section class="pdf-section">
        <table class="pdf-table">
            <tr>
                <th style="width: 23%;">Fecha de decisión</th>
                <td>{{ $proceso->fecha_primera_decision?->format('d/m/Y H:i') ?? '—' }}</td>
                <th style="width: 21%;">Resultado</th>
                <td>{{ $decisionLabel }}</td>
            </tr>
            <tr>
                <th>Fecha de la falta</th>
                <td>{{ \Illuminate\Support\Carbon::parse($proceso->fecha_falta)->format('d/m/Y') }}</td>
                <th>Acta de descargos</th>
                <td>{{ $proceso->descargo ? 'Presentada' : 'Omitida con justificación' }}</td>
            </tr>
            @if (!$closesImmediately)
                <tr>
                    <th>Plazo máximo de apelación</th>
                    <td colspan="3">
                        {{ $proceso->fecha_limite_apelacion?->format('d/m/Y') ?? 'Por confirmar' }}
                    </td>
                </tr>
            @endif
        </table>
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Hechos analizados</div>
        <p style="text-align: left; word-spacing: normal;">{{ $proceso->descripcion_falta }}</p>
    </section>

    @if ($proceso->comentarios_descargos)
        <section class="pdf-section">
            <div class="pdf-section-title">Descargos presentados</div>
            <p style="text-align: left; word-spacing: normal;">{{ $proceso->comentarios_descargos }}</p>
        </section>
    @endif

    <section class="pdf-section">
        <div class="pdf-section-title">Decisión de Gestión Humana</div>
        <p style="text-align: left; word-spacing: normal;">
            Luego de revisar el registro de la falta y la información disponible, se
            adopta como decisión principal: <strong>{{ $decisionLabel }}</strong>.
        </p>

        @if ($proceso->comentarios_gestion_humana)
            <p style="text-align: left; word-spacing: normal;">{{ $proceso->comentarios_gestion_humana }}</p>
        @endif

        @if ($proceso->motivo_cierre)
            <p style="text-align: left; word-spacing: normal;">
                <strong>Motivo del resultado:</strong> {{ $proceso->motivo_cierre }}
            </p>
        @endif
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Medidas registradas</div>
        <ul>
            @if ($proceso->compromiso)<li>Compromiso de mejora.</li>@endif
            @if ($proceso->llamado_atencion)<li>Llamado de atención.</li>@endif
            @if ($proceso->sancion)<li>Sanción.</li>@endif
            @if ($proceso->suspencion == 1)<li>Suspensión.</li>@endif
            @if ($proceso->terminacion_contrato)<li>Terminación de contrato.</li>@endif
            @if (
                !$proceso->compromiso
                && !$proceso->llamado_atencion
                && !$proceso->sancion
                && (int) $proceso->suspencion !== 1
                && !$proceso->terminacion_contrato
            )
                <li>Cierre sin medida disciplinaria.</li>
            @endif
        </ul>
    </section>

    <section class="pdf-section pdf-keep">
        <div class="pdf-section-title">Efecto de la decisión</div>
        @if ($closesImmediately)
            <p style="text-align: left; word-spacing: normal;">
                La decisión cierra el proceso disciplinario y no habilita la etapa de
                apelación.
            </p>
        @else
            <p style="text-align: left; word-spacing: normal;">
                La decisión queda sujeta al procedimiento de apelación. La fecha límite
                registrada para su presentación es
                <strong>{{ $proceso->fecha_limite_apelacion?->format('d/m/Y') ?? 'por confirmar' }}</strong>.
            </p>
        @endif
    </section>

    <section class="pdf-section pdf-keep" style="margin-top: 34px;">
        <table style="width: 100%; border: 0; text-align: center;">
            <tr>
                <td style="width: 50%; border: 0; padding-top: 45px;">
                    ___________________________________<br>
                    <strong>Gestión Humana</strong>
                </td>
                <td style="width: 50%; border: 0; padding-top: 45px;">
                    ___________________________________<br>
                    <strong>{{ $proceso->nombre_trabajador }}</strong><br>
                    Trabajador
                </td>
            </tr>
        </table>
    </section>
@endsection
