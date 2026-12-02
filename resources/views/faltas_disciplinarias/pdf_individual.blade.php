<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>R-GH-02 - Reporte de Faltas Disciplinarias</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            margin: 110px 40px 100px 40px; 
        }
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
        }
        footer {
            position: fixed;
            bottom: 10px;
            left: 0;
            right: 0;
            height: 80px;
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
        }
        .seccion {
            background-color: #c5e1a5;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
        }
        .sub-titulo {
            background-color: #f2f2f2;
            font-weight: bold;
            width: 120px;
        }
    </style>
</head>
<body>
    <header>
        <img src="{{ public_path('images/encabezado_falta.png') }}" style="width: 100%;">
    </header>

    <footer>
        <img src="{{ public_path('images/footer_falta.png') }}" style="width: 100%;">
    </footer>

    <div class="content" style="margin-top: 45px;">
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
                <td class="sub-titulo">Medidas Aplicadas:</td>
                <td colspan="3">
                    {{ $registro->descargo ? '[X] Descargo ' : '[ ] Descargo ' }} |
                    {{ $registro->llamado_atencion ? '[X] Llamado Atención ' : '[ ] Llamado Atención ' }} |
                    {{ $registro->sancion ? '[X] Sanción ' : '[ ] Sanción ' }} |
                    {{ $registro->terminacion_contrato ? '[X] Terminación ' : '[ ] Terminación ' }}
                </td>
            </tr>
        </table>

        <br>

        {{-- SECCIÓN 4: FIRMAS --}}
        <table style="border: none;">
            <tr>
                <td style="border: none; text-align: center;">
                    @if($registro->firma_empleado)
                        <img src="{{ public_path($registro->firma_empleado) }}" style="width: 140px; height: 50px;"><br>
                    @else
                        <br><br><br>
                    @endif
                    __________________________<br>
                    <strong>Firma del Trabajador</strong><br>
                    CC: {{ $registro->numero_documento_trabajador }}
                </td>
                <td style="border: none; text-align: center;">
                    <br><br><br>
                    __________________________<br>
                    <strong>Jefe de Área / GH</strong><br>
                    Diligenciado por: {{ $registro->usuario_que_reporta ?? 'Sistema' }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>