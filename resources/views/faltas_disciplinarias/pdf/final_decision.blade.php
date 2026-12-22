@extends('faltas_disciplinarias.pdf.layout')

@section('pdf_title', 'Decisión final disciplinaria')

@section('pdf_content')
    @php
        $originalDecision = !empty($proceso->decision_principal)
            ? \App\Support\DisciplinaryWorkflow::decisionLabel($proceso->decision_principal)
            : 'No registrada';
        $finalDecision = !empty($proceso->resultado_final)
            ? \App\Support\DisciplinaryWorkflow::decisionLabel($proceso->resultado_final)
            : 'No registrada';
    @endphp

    <section class="pdf-section">
        <table class="pdf-table">
            <tr>
                <th style="width: 23%;">Fecha final</th>
                <td>{{ $proceso->fecha_decision_final?->format('d/m/Y H:i') ?? '—' }}</td>
                <th style="width: 21%;">Resultado final</th>
                <td>{{ $finalDecision }}</td>
            </tr>
            <tr>
                <th>Primera decisión</th>
                <td>{{ $originalDecision }}</td>
                <th>Apelación</th>
                <td>
                    @if ((int) $proceso->apelo === 1)
                        Sí
                    @elseif ((int) $proceso->apelo === 0)
                        No
                    @else
                        No aplicó
                    @endif
                </td>
            </tr>
        </table>
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Antecedentes</div>
        <p style="text-align: left; word-spacing: normal;">
            El proceso disciplinario corresponde a los hechos ocurridos el
            {{ \Illuminate\Support\Carbon::parse($proceso->fecha_falta)->format('d/m/Y') }},
            relacionados con {{ $proceso->tipo_falta ?: $proceso->clase_falta }}.
        </p>
        <p style="text-align: left; word-spacing: normal;">{{ $proceso->descripcion_falta }}</p>
    </section>

    @if ((int) $proceso->apelo === 1)
        <section class="pdf-section">
            <div class="pdf-section-title">Apelación</div>
            <p style="text-align: left; word-spacing: normal;">{{ $proceso->comentario_apelacion }}</p>
        </section>

        <section class="pdf-section">
            <div class="pdf-section-title">Respuesta a la apelación</div>
            <p style="text-align: left; word-spacing: normal;">{{ $proceso->respuesta_apelacion }}</p>
        </section>
    @else
        <section class="pdf-section">
            <div class="pdf-section-title">Apelación</div>
            <p>
                @if ((int) $proceso->apelo === 0)
                    No se presentó apelación a la primera decisión.
                @else
                    La medida adoptada cierra el proceso sin habilitar apelación.
                @endif
            </p>
        </section>
    @endif

    <section class="pdf-section">
        <div class="pdf-section-title">Decisión definitiva</div>
        <p style="text-align: left; word-spacing: normal;">
            Como resultado final se confirma: <strong>{{ $finalDecision }}</strong>.
        </p>

        @if ($proceso->motivo_cierre)
            <p style="text-align: left; word-spacing: normal;">
                <strong>Motivo:</strong> {{ $proceso->motivo_cierre }}
            </p>
        @endif
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Medidas vigentes</div>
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
