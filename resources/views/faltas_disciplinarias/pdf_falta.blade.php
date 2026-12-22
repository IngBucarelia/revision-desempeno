@extends('faltas_disciplinarias.pdf.layout')

@section('pdf_title', 'Registro de Falta Disciplinaria')

@php
    $documento_header = 'images/encabezado_falta.png';
    $documento_footer = 'images/footer_falta.png';
@endphp

@push('pdf_styles')
    @page {
        margin: 132px 76px 112px;
    }

    .pdf-header,
    .pdf-footer {
        left: 0;
        width: 664px;
    }

    .pdf-header {
        top: -122px;
        height: 118px;
    }

    .pdf-footer {
        bottom: -103px;
        height: 91px;
    }

    .falta-document {
        font-size: 10pt;
        line-height: 1.4;
    }

    .falta-line {
        margin: 0 0 10px;
    }

    .falta-line-label {
        display: inline-block;
        width: 38%;
        font-weight: 700;
    }

    .falta-text-block {
        margin: 18px 0;
    }

    .falta-text-block p {
        margin: 7px 0 0;
        text-align: left;
        word-spacing: normal;
        letter-spacing: normal;
        white-space: pre-line;
    }

    .falta-signatures {
        width: 100%;
        margin-top: 18px;
        border: 0;
        table-layout: fixed;
        text-align: center;
    }

    .falta-signatures td {
        width: 33.33%;
        padding: 0 7px 4px;
        border: 0;
        vertical-align: top;
    }

    .falta-signature-image-area {
        height: 74px;
        margin-bottom: 3px;
        text-align: center;
    }

    .falta-signature-image {
        width: auto;
        height: 70px;
        max-width: 145px;
    }

    .falta-signature-line {
        width: 82%;
        margin: 0 auto 5px;
        border-top: 1px solid #000000;
    }
@endpush

@section('pdf_heading')
    <span style="display: none;">Registro de falta disciplinaria</span>
@endsection

@section('pdf_content')
    <div class="falta-document">
        <p class="falta-line">
            <span class="falta-line-label">Nombre del trabajador</span>
            {{ $proceso->nombre_trabajador }}
        </p>
        <p class="falta-line">
            <span class="falta-line-label">Cédula</span>
            {{ $proceso->numero_documento_trabajador }}
        </p>
        <p class="falta-line">
            <span class="falta-line-label">Fecha y hora de cometida la falta</span>
            {{ \Illuminate\Support\Carbon::parse($proceso->fecha_falta)->locale('es')->translatedFormat('d \d\e F \d\e Y') }}
            {{ $proceso->hora_falta ? \Illuminate\Support\Carbon::parse($proceso->hora_falta)->format('h:i a') : '' }}
        </p>
        <p class="falta-line">
            <span class="falta-line-label">Fecha y hora en que se conoció la falta</span>
            {{ \Illuminate\Support\Carbon::parse($proceso->fecha_reporte)->locale('es')->translatedFormat('d \d\e F \d\e Y') }}
            {{ $proceso->hora_reporte ? \Illuminate\Support\Carbon::parse($proceso->hora_reporte)->format('h:i a') : '' }}
        </p>

        <div class="falta-text-block">
            <strong>Descripción de los hechos que configuran la falta:</strong>
            <p>{{ $proceso->descripcion_falta }}</p>
        </div>

        <div class="falta-text-block">
            <strong>Nombre y/o cargos de las personas que presenciaron la falta disciplinaria:</strong>
            <p>
                {{ $proceso->nombre_testigo ?: 'No aplica' }}
                @if ($proceso->cargo_testigo)
                    ({{ $proceso->cargo_testigo }})
                @endif
            </p>
        </div>

        <div class="falta-text-block">
            <strong>Evidencias adicionales que se anexan al presente registro:</strong>
            <p>{{ $proceso->evidencias_adicionales ?: 'No registra.' }}</p>
        </div>

        <div class="falta-text-block">
            <strong>Comentarios adicionales:</strong>
            <p>{{ $proceso->comentarios_adicionales ?: 'No registra.' }}</p>
        </div>

        <table class="falta-signatures">
            <tr>
                <td>
                    <div class="falta-signature-image-area">
                        @if (!empty($proceso->firma_empleado) && is_file(public_path($proceso->firma_empleado)))
                            <img
                                class="falta-signature-image"
                                src="{{ public_path($proceso->firma_empleado) }}"
                            >
                        @endif
                    </div>
                    <div class="falta-signature-line"></div>
                    <strong>Firma del director de área</strong><br>
                    <small>Fecha y hora</small>
                </td>
                <td>
                    <div class="falta-signature-image-area"></div>
                    <div class="falta-signature-line"></div>
                    <strong>Firma de quien reporta el informe</strong><br>
                    <small>Fecha y hora</small>
                </td>
                <td>
                    <div class="falta-signature-image-area"></div>
                    <div class="falta-signature-line"></div>
                    <strong>Firma de quien recibe el informe</strong><br>
                    <small>Fecha y hora</small>
                </td>
            </tr>
        </table>
    </div>
@endsection
