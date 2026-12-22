@extends('faltas_disciplinarias.pdf.layout')

@section('pdf_title', 'Recibimiento de apelación')

@section('pdf_content')
    @php
        $decisionLabel = \App\Support\DisciplinaryWorkflow::decisionLabel($proceso->decision_principal);
    @endphp

    <section class="pdf-section">
        <p style="text-align: left; word-spacing: normal;">
            Se deja constancia de que la empresa recibió la apelación presentada por
            <strong>{{ $proceso->nombre_trabajador }}</strong>, identificado(a) con cédula
            <strong>{{ $proceso->numero_documento_trabajador }}</strong>, frente a la
            primera decisión de tipo <strong>{{ $decisionLabel }}</strong>.
        </p>
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Información del recibimiento</div>
        <table class="pdf-table">
            <tr>
                <th style="width: 24%;">Fecha de recibo</th>
                <td>{{ $proceso->fecha_apelacion?->format('d/m/Y H:i') ?? '—' }}</td>
                <th style="width: 22%;">Primera decisión</th>
                <td>{{ $decisionLabel }}</td>
            </tr>
            <tr>
                <th>Fecha de la decisión</th>
                <td>{{ $proceso->fecha_primera_decision?->format('d/m/Y') ?? '—' }}</td>
                <th>Estado</th>
                <td>En revisión de apelación</td>
            </tr>
        </table>
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Argumentos recibidos</div>
        <p style="text-align: left; word-spacing: normal;">
            {{ $proceso->comentario_apelacion ?: 'No se registraron comentarios adicionales.' }}
        </p>
        @if (is_array($appeal_attachment ?? null))
            <p style="text-align: left;">
                <strong>Documento adjunto:</strong>
                {{ $appeal_attachment['nombre'] ?? 'Archivo de apelación' }}
            </p>
        @endif
    </section>

    <section class="pdf-section">
        <p style="text-align: left; word-spacing: normal;">
            La apelación queda incorporada al expediente disciplinario para su análisis
            y posterior respuesta formal.
        </p>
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
