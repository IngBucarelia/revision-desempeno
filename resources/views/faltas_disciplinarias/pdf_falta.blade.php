@extends('faltas_disciplinarias.pdf.layout')

@section('pdf_title', 'Registro de Falta Disciplinaria')

@push('pdf_styles')
    .falta-title-card {
        margin: 4px 28px 16px;
        padding: 14px 18px 12px;
        border: 2px solid #6b9b62;
        background: #f2f8ef;
        text-align: center;
    }

    .falta-title-eyebrow {
        margin-bottom: 3px;
        color: #245b31;
        font-size: 8pt;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    .falta-title-card h1 {
        margin: 0;
        color: #164b2c;
        font-size: 16pt;
        line-height: 1.2;
        text-transform: uppercase;
    }

    .falta-title-code {
        margin-top: 5px;
        color: #3f5f47;
        font-size: 8.5pt;
    }

    .falta-data-table {
        width: 100%;
        margin-bottom: 12px;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 8.8pt;
    }

    .falta-data-table th,
    .falta-data-table td {
        padding: 5px 6px;
        border: 1px solid #658265;
        vertical-align: top;
    }

    .falta-table-heading {
        background: #2f7d32;
        color: #ffffff;
        font-size: 9pt;
        font-weight: 700;
        text-align: left;
        text-transform: uppercase;
    }

    .falta-label {
        width: 21%;
        background: #eaf3e7;
        color: #1f4e2d;
        font-weight: 700;
    }

    .falta-text {
        min-height: 42px;
        line-height: 1.35;
        letter-spacing: normal;
        text-align: left;
        word-break: normal;
        word-spacing: normal;
        overflow-wrap: break-word;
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
        padding: 44px 7px 4px;
        border: 0;
        vertical-align: top;
    }

    .falta-signature-line {
        width: 88%;
        margin: 0 auto 5px;
        border-top: 1px solid #263c2d;
    }
@endpush

@section('pdf_heading')
    <div class="falta-title-card">
        <div class="falta-title-eyebrow">Registro disciplinario</div>
        <h1>Falta disciplinaria</h1>
        <div class="falta-title-code">
            Proceso FD-{{ optional($proceso->created_at)->format('Y') ?: date('Y') }}-{{ str_pad((string) $proceso->id, 4, '0', STR_PAD_LEFT) }}
            · Código {{ $proceso->codigo ?: 'Sin código' }}
        </div>
    </div>
@endsection

@section('pdf_content')
    <table class="falta-data-table">
        <tr>
            <th colspan="4" class="falta-table-heading">Datos del trabajador y del proceso</th>
        </tr>
        <tr>
            <td class="falta-label">Nombre del trabajador</td>
            <td>{{ $proceso->nombre_trabajador }}</td>
            <td class="falta-label">Documento</td>
            <td>{{ $proceso->numero_documento_trabajador }}</td>
        </tr>
        <tr>
            <td class="falta-label">Contrato</td>
            <td>{{ $proceso->codigo ?: 'No registrado' }}</td>
            <td class="falta-label">Labor</td>
            <td>{{ $proceso->labor ?: 'No registrada' }}</td>
        </tr>
        <tr>
            <td class="falta-label">Fecha de la falta</td>
            <td>
                {{ \Illuminate\Support\Carbon::parse($proceso->fecha_falta)->format('d/m/Y') }}
                {{ $proceso->hora_falta ? substr((string) $proceso->hora_falta, 0, 5) : '' }}
            </td>
            <td class="falta-label">Fecha del reporte</td>
            <td>
                {{ \Illuminate\Support\Carbon::parse($proceso->fecha_reporte)->format('d/m/Y') }}
                {{ $proceso->hora_reporte ? substr((string) $proceso->hora_reporte, 0, 5) : '' }}
            </td>
        </tr>
        <tr>
            <td class="falta-label">Tipo de falta</td>
            <td>{{ $proceso->tipo_falta ?: 'No registrado' }}</td>
            <td class="falta-label">Clase de falta</td>
            <td>{{ $proceso->clase_falta ?: 'No registrada' }}</td>
        </tr>
        @if (!empty($proceso->cantidad))
            <tr>
                <td class="falta-label">Cantidad / reincidencia</td>
                <td colspan="3">{{ $proceso->cantidad }}</td>
            </tr>
        @endif
    </table>

    <table class="falta-data-table">
        <tr>
            <th colspan="4" class="falta-table-heading">Detalle de la falta</th>
        </tr>
        <tr>
            <td class="falta-label">Descripción de los hechos</td>
            <td colspan="3" class="falta-text">{{ $proceso->descripcion_falta }}</td>
        </tr>
        <tr>
            <td class="falta-label">Testigo</td>
            <td>{{ $proceso->nombre_testigo ?: 'No aplica' }}</td>
            <td class="falta-label">Cargo</td>
            <td>{{ $proceso->cargo_testigo ?: 'No aplica' }}</td>
        </tr>
        <tr>
            <td class="falta-label">Evidencias adicionales</td>
            <td colspan="3" class="falta-text">
                {{ $proceso->evidencias_adicionales ?: 'Sin descripción adicional de evidencias.' }}
            </td>
        </tr>
        <tr>
            <td class="falta-label">Comentarios adicionales</td>
            <td colspan="3" class="falta-text">
                {{ $proceso->comentarios_adicionales ?: 'Sin comentarios adicionales.' }}
            </td>
        </tr>
    </table>

    @if ($proceso->comentarios_gestion_humana || $proceso->comentarios_descargos)
        <table class="falta-data-table">
            <tr>
                <th colspan="4" class="falta-table-heading">Gestión del proceso</th>
            </tr>
            @if ($proceso->comentarios_gestion_humana)
                <tr>
                    <td class="falta-label">Gestión Humana</td>
                    <td colspan="3" class="falta-text">{{ $proceso->comentarios_gestion_humana }}</td>
                </tr>
            @endif
            @if ($proceso->comentarios_descargos)
                <tr>
                    <td class="falta-label">Descargos presentados</td>
                    <td colspan="3" class="falta-text">{{ $proceso->comentarios_descargos }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($proceso->comentario_apelacion || $proceso->respuesta_apelacion)
        <table class="falta-data-table">
            <tr>
                <th colspan="4" class="falta-table-heading">Apelación</th>
            </tr>
            @if ($proceso->comentario_apelacion)
                <tr>
                    <td class="falta-label">Apelación presentada</td>
                    <td colspan="3" class="falta-text">{{ $proceso->comentario_apelacion }}</td>
                </tr>
            @endif
            @if ($proceso->respuesta_apelacion)
                <tr>
                    <td class="falta-label">Respuesta</td>
                    <td colspan="3" class="falta-text">{{ $proceso->respuesta_apelacion }}</td>
                </tr>
            @endif
        </table>
    @endif

    <table class="falta-signatures">
        <tr>
            <td>
                @if (!empty($proceso->firma_empleado) && is_file(public_path($proceso->firma_empleado)))
                    <img
                        src="{{ public_path($proceso->firma_empleado) }}"
                        style="max-width: 145px; max-height: 70px; margin-bottom: 4px;"
                    ><br>
                @endif
                <div class="falta-signature-line"></div>
                <strong>Director de área</strong><br>
                <small>Firma / Fecha / Hora</small>
            </td>
            <td>
                <div class="falta-signature-line"></div>
                <strong>Quien reporta</strong><br>
                <small>Firma / Fecha / Hora</small>
            </td>
            <td>
                <div class="falta-signature-line"></div>
                <strong>Quien recibe</strong><br>
                <small>Firma / Fecha / Hora</small>
            </td>
        </tr>
    </table>
@endsection
