<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>R-48-207 - Faltas Disciplinarias</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            margin: 90px 40px 70px 40px; /* menos espacio abajo */
            text-align: justify;
        }

        header {
            position: fixed;
            top: -30px;
            left: 0;
            right: 0;
            height: 90px;
        }


        p {
                text-align: justify;
                text-justify: inter-word;
                margin: 0 0 10px 0;
            }


        footer {
            position: fixed;
            bottom: -10px;
            left: 0;
            right: 0;
            height: 80px;
        }

        .content {
            margin-top: 80px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td, th {
            border: 1px solid #000;
            padding: 4px;
            vertical-align: top;
        }

        .signatures {
            margin-top: 20px;
            page-break-inside: avoid; /* CLAVE */
        }
        .signature-line {
            margin-top: 40px;
        }
        .signature-name {
            margin-top: 5px;
            font-weight: bold;
        }
        .signature-role {
            font-size: 10px;
        }

    </style>
</head>
<body>

    <header>
        <img src="{{ public_path('images/encabezado_llamado.png') }}" style="width: 100%;">
    </header>

   

    <div class="content" style="line-height: 1.8;">
    <p>El pedral, Puerto Wilches, {{ \Carbon\Carbon::parse($proceso->fecha_notificacion)->translatedFormat('F d \d\e Y') }}.</p>


    <p>Señor:</p>
    <p><strong>{{ $proceso->trabajador }}</strong></p>
<p><strong>{{ $rolEmpleado }}</strong></p>
    <p>E.S.M.</p>


    <p><strong>Asunto: Recordatorio de Funciones</strong></p>

    

    <p>
        De acuerdo a lo informado por el supervisor <strong>{{ $proceso->nombre_notificacion }}</strong>
        el día {{ \Carbon\Carbon::parse($proceso->fecha_falta)->format('d/m/Y') }} el operario
        <strong>{{ $proceso->trabajador }}</strong>, {{ $proceso->descripcion_falta }}
    </p>



    <p>
        Por lo anterior lo invito a tomar conciencia de sus acciones repercuten en los resultados
        de la compañía y por eso se hace indispensable que se cumpla estrictamente lo establecido
        por la empresa.
    </p>


<div class="signatures">
    <table style="width:100%; border:0;">
        <tr>
            <!-- FIRMA JEFE -->
            <td style="width:50%; text-align:center; border:0;">
                <div class="signature-line">
                    _________________________________
                </div>
                <div class="signature-name">
                    {{ $proceso->jefeUsuario->name ?? 'Sin jefe asignado' }}
                </div>
                <div class="signature-role">
                    Aprueba Llamado
                </div>
            </td>

            <!-- FIRMA EMPLEADO -->
            <td style="width:50%; text-align:center; border:0;">
                <div class="signature-line">
                    _________________________________
                </div>
                <div class="signature-name">
                    {{ $proceso->trabajador }}
                </div>
                <div class="signature-role">
                    Empleado
                </div>
            </td>
        </tr>
    </table>
</div>


</div>

 <footer>
        <img src="{{ public_path('images/footer_llamado.png') }}" style="width: 100%;">
    </footer>
</body>
</html>
