@extends('faltas_disciplinarias.pdf.layout')

@section('pdf_title', 'Preguntas preparadas para la diligencia de descargos')

@push('pdf_styles')
    .question-guide-item {
        margin: 0 0 13px;
        padding: 0 0 10px;
        border-bottom: 1px solid #a7b4aa;
        page-break-inside: avoid;
    }

    .question-guide-text {
        margin: 0 0 7px;
        color: #1f2937;
        font-weight: 700;
        text-align: left;
    }

    .question-guide-space {
        min-height: 34px;
        padding: 5px 7px;
        border: 1px dashed #9aa89d;
        color: #64748b;
        font-size: 8.5pt;
        text-align: left;
    }
@endpush

@section('pdf_content')
    <section class="pdf-section">
        <table class="pdf-table">
            <tr>
                <th style="width: 23%;">Preparación</th>
                <td>{{ $cuestionario->titulo }}</td>
                <th style="width: 18%;">Versión</th>
                <td>{{ $cuestionario->version }}</td>
            </tr>
            <tr>
                <th>Fecha de audiencia</th>
                <td>{{ $proceso->fecha_citacion ? \Illuminate\Support\Carbon::parse($proceso->fecha_citacion)->format('d/m/Y') : 'Por definir' }}</td>
                <th>Hora</th>
                <td>{{ $proceso->hora_citacion ? substr((string) $proceso->hora_citacion, 0, 5) : 'Por definir' }}</td>
            </tr>
            <tr>
                <th>Descripción</th>
                <td colspan="3">{{ $cuestionario->descripcion ?: 'Listado previo de preguntas para la diligencia.' }}</td>
            </tr>
        </table>
    </section>

    <section class="pdf-section">
        <div class="pdf-section-title">Preguntas preparadas</div>
        <p style="font-size: 8.5pt; color: #64748b; text-align: left;">
            Este documento contiene únicamente preguntas. Las respuestas se diligencian en el acta
            durante la audiencia y pueden adicionarse nuevas preguntas en ese momento.
        </p>

        @forelse ($preguntas_snapshot as $item)
            <div class="question-guide-item">
                <p class="question-guide-text">{{ $item['orden'] }}. {{ $item['texto'] }}</p>
                <div class="question-guide-space">Respuesta: se diligencia durante el acta.</div>
            </div>
        @empty
            <p>No existen preguntas registradas.</p>
        @endforelse
    </section>

    <section class="pdf-section pdf-keep" style="margin-top: 22px;">
        <table style="width: 100%; border: 0; text-align: center;">
            <tr>
                <td style="width: 50%; border: 0; padding-top: 42px;">
                    _________________________________<br>
                    <strong>Gestión Humana</strong>
                </td>
                <td style="width: 50%; border: 0; padding-top: 42px;">
                    _________________________________<br>
                    <strong>{{ $proceso->nombre_trabajador }}</strong>
                </td>
            </tr>
        </table>
    </section>
@endsection
