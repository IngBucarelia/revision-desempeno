<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>R-GH-02 - Reporte de Faltas Disciplinarias</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            margin: 132px 76px 112px;
        }
        header {
            position: fixed;
            top: -122px;
            left: 0;
            width: 664px;
            height: 118px;
        }
        footer {
            position: fixed;
            bottom: -103px;
            left: 0;
            width: 664px;
            height: 91px;
        }
        header img, footer img {
            display: block;
            width: 100%;
            height: 100%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            word-wrap: break-word;
            margin-bottom: 10px;
        }
        td, th {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: top;
            text-align: left;
            word-spacing: normal;
            letter-spacing: normal;
        }
        .firma-celda {
            border: none;
            text-align: center;
            vertical-align: top;
        }
        .firma-area {
            height: 62px;
            text-align: center;
        }
        .seccion {
            background-color: #ffffff;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
        }
        .sub-titulo {
            background-color: #ffffff;
            font-weight: bold;
            width: 120px;
        }
    </style>
</head>
<body>
    <header>
        <img src="{{ public_path('images/encabezado_falta.png') }}">
    </header>

    <footer>
        <img src="{{ public_path('images/footer_falta.png') }}">
    </footer>

    @php
        $decisionDefinitions = config('disciplinary_workflow.decisions', []);
        $stateLabels = \App\Support\DisciplinaryWorkflow::stateLabels();
        $stateLabel = $stateLabels[(int) $registro->estado] ?? 'Desconocido';
        $decisionLabel = $decisionDefinitions[$registro->decision_principal]['label'] ?? 'No registrada';
        $resultLabel = $decisionDefinitions[$registro->resultado_final]['label'] ?? 'Pendiente';
    @endphp

    <div class="content">
        {{-- SECCIÓN 1: IDENTIFICACIÓN DEL TRABAJADOR --}}
        <table>
            <tr><td colspan="4" class="seccion">IDENTIFICACIÓN DEL TRABAJADOR</td></tr>
            <tr>
                <td class="sub-titulo">Nombre:</td>
                <td>{{ $registro->nombre_trabajador }}</td>
                <td class="sub-titulo">Documento:</td>
                <td>{{ $registro->numero_documento_trabajador }}</td>
            </tr>
            <tr>
                <td class="sub-titulo">Labor:</td>
                <td colspan="3">{{ $registro->labor }}</td>
            </tr>
        </table>

        {{-- SECCIÓN 2: DETALLES DE LA FALTA --}}
        <table>
            <tr><td colspan="4" class="seccion">DETALLES DE LA INCIDENCIA ({{ $registro->codigo }})</td></tr>
            <tr>
                <td class="sub-titulo">Fecha Reporte:</td>
                <td>{{ $registro->fecha_reporte }} {{ $registro->hora_reporte }}</td>
                <td class="sub-titulo">Fecha Falta:</td>
                <td>{{ $registro->fecha_falta }} {{ $registro->hora_falta }}</td>
            </tr>
            <tr>
                <td class="sub-titulo">Clase de Falta:</td>
                <td>{{ $registro->clase_falta }}</td>
                <td class="sub-titulo">Cantidad:</td>
                <td>{{ $registro->cantidad }}</td>
            </tr>
            <tr>
                <td colspan="4" class="sub-titulo">Descripción de los hechos:</td>
            </tr>
            <tr>
                <td colspan="4" style="height: 80px;">{{ $registro->descripcion_falta }}</td>
            </tr>
        </table>

        {{-- SECCIÓN 3: TESTIGO Y GESTIÓN --}}
        <table>
            <tr><td colspan="4" class="seccion">TESTIGOS Y GESTIÓN HUMANA</td></tr>
            <tr>
                <td class="sub-titulo">Testigo:</td>
                <td>{{ $registro->nombre_testigo ?? 'N/A' }}</td>
                <td class="sub-titulo">Cargo Testigo:</td>
                <td>{{ $registro->cargo_testigo ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td class="sub-titulo">Comentarios:</td>
                <td colspan="3">{{ $registro->comentarios_adicionales }}</td>
            </tr>
            <tr>
                <td class="sub-titulo">Estado:</td>
                <td>{{ $stateLabel }}</td>
                <td class="sub-titulo">Decisión:</td>
                <td>{{ $decisionLabel }}</td>
            </tr>
            <tr>
                <td class="sub-titulo">Resultado final:</td>
                <td colspan="3">{{ $resultLabel }}</td>
            </tr>
            <tr>
                <td class="sub-titulo">Medidas Aplicadas:</td>
                <td colspan="3">
                    {{ $registro->descargo ? '[X] Descargo ' : '[ ] Descargo ' }} |
                    {{ $registro->compromiso ? '[X] Compromiso ' : '[ ] Compromiso ' }} |
                    {{ $registro->llamado_atencion ? '[X] Llamado Atención ' : '[ ] Llamado Atención ' }} |
                    {{ $registro->sancion ? '[X] Sanción ' : '[ ] Sanción ' }} |
                    {{ (int) $registro->suspencion === 1 ? '[X] Suspensión ' : '[ ] Suspensión ' }} |
                    {{ (int) $registro->suspencion === 5 ? '[X] Cierre sin sanción ' : '[ ] Cierre sin sanción ' }} |
                    {{ $registro->terminacion_contrato ? '[X] Terminación ' : '[ ] Terminación ' }}
                </td>
            </tr>
        </table>

        <br>

        {{-- SECCIÓN 4: FIRMAS --}}
        <table style="border: none;">
            <tr>
                <td class="firma-celda">
                    <div class="firma-area">
                        @if($registro->firma_empleado)
                            <img src="{{ public_path($registro->firma_empleado) }}" style="width: 140px; height: 50px;">
                        @endif
                    </div>
                    __________________________<br>
                    <strong>Firma del Trabajador</strong><br>
                    CC: {{ $registro->numero_documento_trabajador }}
                </td>
                <td class="firma-celda">
                    <div class="firma-area"></div>
                    __________________________<br>
                    <strong>Jefe de Área / GH</strong><br>
                    Diligenciado por: {{ $registro->usuario_que_reporta ?? 'Sistema' }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>