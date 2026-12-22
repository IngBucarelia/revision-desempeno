@extends('faltas_disciplinarias.pdf.layout')

@php
    $hearingData = $descargo->datos_acta ?? [];
    $responseIdentifier = $hearingData['identificador_respuesta'] ?? 'RTA';
    $hearingDate = !empty($hearingData['fecha_diligencia'])
        ? \Illuminate\Support\Carbon::parse($hearingData['fecha_diligencia'])
        : now();
    $notificationDate = $proceso->fecha_envio_aviso
        ? \Illuminate\Support\Carbon::parse($proceso->fecha_envio_aviso)
        : null;
@endphp

@section('pdf_title', 'Acta de diligencia de descargos')

@push('pdf_styles')
    .hearing-copy,
    .hearing-copy p,
    .hearing-copy td {
        text-align: left;
        word-spacing: normal;
        letter-spacing: normal;
    }

    .hearing-question {
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid #a7b4aa;
        page-break-inside: avoid;
    }

    .hearing-question h3 {
        margin: 0 0 5px;
        color: #1f2937;
        font-size: 10pt;
        text-align: left;
    }

    .hearing-answer {
        margin: 0;
        white-space: pre-line;
    }

    .hearing-signatures {
        width: 100%;
        border: 0;
        table-layout: fixed;
        text-align: center;
    }

    .hearing-signatures td {
        padding: 48px 7px 7px;
        border: 0;
        vertical-align: top;
    }
@endpush

@section('pdf_content')
    <div class="hearing-copy">
        <section class="pdf-section">
            <table class="pdf-table">
                <tr>
                    <th style="width: 20%;">Acta No.</th>
                    <td>{{ $hearingData['numero'] ?? 'ACTA-' . $proceso->codigo }}</td>
                    <th style="width: 18%;">Proceso</th>
                    <td>{{ $proceso->codigo }}</td>
                </tr>
                <tr>
                    <th>Fecha</th>
                    <td>{{ $hearingDate->format('d/m/Y') }}</td>
                    <th>Hora de inicio</th>
                    <td>{{ $hearingData['hora_inicio'] ?? 'No registrada' }}</td>
                </tr>
                <tr>
                    <th>Lugar</th>
                    <td colspan="3">{{ $hearingData['lugar'] ?? $proceso->lugar_citacion }}</td>
                </tr>
            </table>
        </section>

        <section class="pdf-section">
            <p>
                En Puerto Wilches, el {{ $hearingDate->locale('es')->translatedFormat('d \d\e F \d\e Y') }},
                siendo las {{ $hearingData['hora_inicio'] ?? 'hora no registrada' }}, en
                {{ $hearingData['lugar'] ?? $proceso->lugar_citacion }}, se lleva a cabo la diligencia
                de descargos del proceso disciplinario de
                <strong>{{ $proceso->nombre_trabajador }}</strong>, identificado(a) con cédula de
                ciudadanía número <strong>{{ $proceso->numero_documento_trabajador }}</strong>.
            </p>

            <p>
                Por parte de la empresa asiste
                <strong>{{ $descargo->firma_responsable ?: 'Gestión Humana' }}</strong>,
                {{ $descargo->responsable_cargo ?: 'responsable del proceso' }}.
                @if (!empty($hearingData['acompanante_nombre']))
                    Por el trabajador asiste <strong>{{ $hearingData['acompanante_nombre'] }}</strong>
                    @if (!empty($hearingData['acompanante_cargo']))
                        en calidad de {{ $hearingData['acompanante_cargo'] }}
                    @endif
                    .
                @else
                    El trabajador manifiesta la condición de acompañamiento:
                    <strong>{{ $hearingData['acompanamiento'] ?? 'Sin acompañante' }}</strong>.
                @endif
            </p>

            <p>
                <strong>Objeto:</strong>
                {{ ($hearingData['objeto'] ?? '') ?: 'Escuchar en descargos al trabajador y consignar sus explicaciones, respuestas y soportes.' }}
            </p>
        </section>

        <section class="pdf-section">
            <div class="pdf-section-title">Antecedentes de la citación</div>
            <p>
                La formulación de cargos y la citación fueron conocidas por el trabajador
                @if ($notificationDate)
                    el {{ $notificationDate->locale('es')->translatedFormat('d \d\e F \d\e Y') }}
                    por {{ $proceso->medio_notificacion_citacion ?: 'el medio registrado en el proceso' }}.
                @else
                    por el medio registrado en el expediente; la fecha de notificación no fue diligenciada.
                @endif
                Los hechos imputados se encuentran descritos en el documento que integra la citación y
                la formulación de cargos.
            </p>
            <p>
                Se ofreció al trabajador la posibilidad de ejercer su derecho de defensa, controvertir
                los hechos, presentar explicaciones y aportar pruebas o acompañantes, sin menoscabar
                la oportunidad de presentar testigos.
            </p>
        </section>

        <section class="pdf-section">
            <div class="pdf-section-title">Generales del trabajador</div>
            <table class="pdf-table">
                <tr>
                    <th style="width: 22%;">Nombre</th>
                    <td>{{ $proceso->nombre_trabajador }}</td>
                    <th style="width: 18%;">Documento</th>
                    <td>{{ $proceso->numero_documento_trabajador }}</td>
                </tr>
                <tr>
                    <th>Dirección</th>
                    <td>{{ $descargo->direccion_trabajador ?: 'No registrada' }}</td>
                    <th>Teléfono</th>
                    <td>{{ $descargo->telefono_trabajador ?: 'No registrado' }}</td>
                </tr>
                <tr>
                    <th>Labor</th>
                    <td colspan="3">{{ $descargo->labor ?: $proceso->labor }}</td>
                </tr>
            </table>

            <p>
                Se exhorta al citado para que responda en forma concreta y clara. Las respuestas se
                consignan fielmente con el identificador <strong>{{ $responseIdentifier }}</strong>.
                Como secretaría del acta actúa
                <strong>{{ ($hearingData['secretario'] ?? '') ?: $descargo->firma_responsable ?: 'la persona registrada por Gestión Humana' }}</strong>.
            </p>
        </section>

        <section class="pdf-section">
            <div class="pdf-section-title">Interrogatorio</div>

            @forelse ($preguntas_snapshot as $item)
                <div class="hearing-question">
                    <h3>{{ $item['orden'] }}. {{ $item['texto'] }}</h3>
                    <p class="hearing-answer">
                        <strong>{{ $responseIdentifier }}:</strong>
                        {{ $item['respuesta'] ?: 'Sin respuesta registrada.' }}
                    </p>
                    @if (($item['origen'] ?? '') === 'diligencia')
                        <p style="margin: 4px 0 0; color: #64748b; font-size: 8pt;">
                            Pregunta incorporada durante la diligencia.
                        </p>
                    @endif
                </div>
            @empty
                <p>No se registraron preguntas para esta diligencia.</p>
            @endforelse
        </section>

        @if (!empty($descargo->testigos) || !empty($hearingData['observaciones_asistentes']))
            <section class="pdf-section">
                <div class="pdf-section-title">Asistentes y observaciones</div>

                @if (!empty($descargo->testigos))
                    <table class="pdf-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Cargo o condición</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($descargo->testigos as $witness)
                                <tr>
                                    <td>{{ $witness['nombre'] ?? '' }}</td>
                                    <td>{{ $witness['cargo'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if (!empty($hearingData['observaciones_asistentes']))
                    <p class="hearing-answer">{{ $hearingData['observaciones_asistentes'] }}</p>
                @endif
            </section>
        @endif

        <section class="pdf-section">
            <div class="pdf-section-title">Cierre de la diligencia</div>
            <p class="hearing-answer">{{ $descargo->comentarios ?: 'Sin comentarios finales.' }}</p>
            <p>
                Se da por terminada la diligencia a las
                <strong>{{ $hearingData['hora_fin'] ?? 'hora no registrada' }}</strong>,
                previa lectura de lo consignado. El trabajador, los asistentes y la empresa pueden
                formular las observaciones que estimen pertinentes antes de la firma.
            </p>
        </section>

        <section class="pdf-section pdf-keep" style="margin-top: 28px;">
            <div class="pdf-section-title">Firmas</div>
            <table class="hearing-signatures">
                <tr>
                    <td style="width: 50%;">
                        ___________________________________<br>
                        <strong>{{ $descargo->firma_implicado }}</strong><br>
                        Trabajador
                    </td>
                    <td style="width: 50%;">
                        ___________________________________<br>
                        <strong>{{ $descargo->firma_responsable ?: 'Gestión Humana' }}</strong><br>
                        {{ $descargo->responsable_cargo ?: 'Responsable del proceso' }}
                    </td>
                </tr>
            </table>

            @if (!empty($descargo->testigos))
                <table class="hearing-signatures" style="margin-top: 14px;">
                    <tr>
                        @foreach ($descargo->testigos as $witness)
                            <td>
                                ___________________________________<br>
                                <strong>{{ $witness['nombre'] ?? 'Nombre por registrar' }}</strong><br>
                                {{ $witness['cargo'] ?? 'Asistente / testigo' }}
                            </td>
                            @if ($loop->iteration % 2 === 0 && !$loop->last)
                                </tr><tr>
                            @endif
                        @endforeach
                    </tr>
                </table>
            @endif
        </section>

        <p style="margin-top: 15px; text-align: center; font-size: 8.5pt;">
            Acta {{ $hearingData['numero'] ?? $descargo->id }} ·
            Estado: {{ ucfirst($descargo->estado) }} ·
            @if ($descargo->fecha_finalizacion)
                Finalizada el {{ $descargo->fecha_finalizacion->format('d/m/Y H:i') }}
            @else
                Borrador
            @endif
        </p>
    </div>
@endsection
