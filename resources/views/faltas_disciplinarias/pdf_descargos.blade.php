<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acta de Descargos - {{ $proceso->codigo }}</title>
    <style>
    @page {
        margin: 132px 34px 132px 34px;
    }

    body {
        font-family: Arial, sans-serif;
        line-height: 1.6;
        font-size: 10pt;
    }

    header {
        position: fixed;
        top: -120px;
        left: 0;
        right: 0;
        height: 112px;
        text-align: center;
    }

    footer {
        position: fixed;
        bottom: -120px;
        left: 0;
        right: 0;
        height: 112px;
        text-align: center;
    }

    .content,
    .content p {
        text-align: left;
        word-spacing: normal;
        letter-spacing: normal;
    }

    .content p {
        white-space: pre-line;
    }
    header img, footer img {
        width: 100%;
        height: 112px;
    }

    .title {
        font-size: 14pt;
        font-weight: bold;
        text-align: center;
        margin: 15px 0;
    }

    .firmas-principales {
    width: 100%;
    margin-top: 40px;
    text-align: center;
}

.firmas-principales td {
    width: 50%;
    vertical-align: top;
    padding: 10px;
}

.firmas-testigos {
    width: 100%;
    margin-top: 20px;
    text-align: center;
}

.firmas-testigos td {
    width: 33%;
    padding: 15px 10px;
    vertical-align: top;
}

.firma-box {
    width: 100%;
    text-align: center;
}

.firma-linea {
    border-top: 1px solid #000;
    width: 80%;
    margin: 0 auto 5px;
}
</style>

</head>
<body>

    <header>
        <img src="{{ public_path('formato/header.jpg') }}">
    </header>


    <div class="title">ACTA DE DESCARGOS</div>

    <div class="content">
        <p>En Puerto Wilches, a los {{ $fecha_actual }} siendo las {{ $hora_actual }} en la Sala de Gestión Humana donde funcionan las dependencias de la empresa <strong>PALMAS OLEAGINOSAS BUCARELIA S.A.S.</strong>, se reúnen: por el Sindicato acompaña la diligencia el señor <strong>{{ strtoupper($descargo->testigos[0]['nombre'] ?? '[NOMBRE]') }}</strong> por la empresa la señora <strong>NANCY ELENA ROMERO NARVAEZ</strong>, Directora de Gestión Humana.</p>

        <p class="mt-4">El objeto fundamental de la presente diligencia, es el de escuchar en descargos al señor <strong><span class="text-bold">{{ $proceso->nombre_trabajador }}</span></strong> identificado con cédula de ciudadanía número <strong><span class="text-bold">{{ $proceso->numero_documento_trabajador }}</span></strong>, respecto a los hechos relacionados con el presunto incumplimiento de obligaciones especiales del trabajador y violación de prohibiciones.</p>

        <p class="mt-4">Hechos que constituyen un presunto incumplimiento a los deberes y obligaciones que tiene como trabajador, los cuales se encuentran estipulados en el reglamento de <strong>PALMAS OLEAGINOSAS BUCARELIA S.A.S.</strong>, el perfil del cargo, su contrato laboral. Hechos que se describieron en la citación a la Diligencia de Descargos, de la cual fue notificado al colaborador el día {{ \Carbon\Carbon::parse($proceso->fecha_envio_aviso)->locale('es')->translatedFormat('d \d\e\l \m\e\s \d\e F \d\e Y') }}, cumpliendo así con el tiempo que, según el procedimiento debe transcurrir entre la notificación y la Audiencia.</p>

        <p class="mt-4">Se le ofreció al trabajador citado la opción de estar acompañado en esta diligencia por un compañero de trabajo, para que actúe como testigo de la misma condición, expresa que viene acompañado de los representantes de la organización sindical.</p>

        <p class="mt-4">El trabajador citado a descargos refiere sus generales de ley así, Nombre: <strong><span class="text-bold">{{ $proceso->nombre_trabajador }}</span></strong>, mayor de edad, identificado con la cédula de ciudadanía número <strong><span class="text-bold">{{ $proceso->numero_documento_trabajador }}</span></strong> residente en <strong><span class="text-underline">{{ $descargo->direccion_trabajador ?? '[DIRECCIÓN]' }}</span></strong>, celular <strong><span class="text-underline">{{ $descargo->telefono_trabajador ?? '[TELÉFONO]' }}</span></strong>, funciones que desempeña actualmente son las relacionadas al cargo de {{ $proceso->labor ?? '[CARGO]' }}.</p>

        <p class="mt-4">Como secretaria actúa Nancy Elena Romero Narvaez, quien enterada manifiesta su aceptación.</p>

        <p class="mt-4">Se exhorta al citado, para que dé respuesta en forma concreta y clara a cada uno de los interrogantes que se le efectuarán en el curso de la Diligencia de Descargos y se le solicita hablar en forma pausada para que sus respuestas y comentarios sean consignados en el Acta de la Diligencia fielmente.</p>

        <div class="title mt-4">INTERROGATORIO</div>

            @foreach($proceso->cuestionarios as $cuestionario)
                <h4 style="margin-top: 10px;">{{ $cuestionario->titulo }}</h4>

                @foreach($cuestionario->preguntas as $index => $pregunta)
                    <p class="mt-3 text-bold">
                        {{ $loop->iteration }}. {{ $pregunta->pregunta }}
                    </p>

                    <p class="mt-1">
                        @if(isset($descargo->respuestas[$pregunta->id]))
                            {{ $descargo->respuestas[$pregunta->id] }}
                        @else
                            <span>[SIN RESPUESTA]</span>
                        @endif
                    </p>
                @endforeach
            @endforeach

        <div class="title mt-4">Comentarios Finales </div>

        <div >               
                <p>{{ $descargo->comentarios ?? 'sin comentarios finales' }}</p>
        </div><br><br><br>

    <div class="title mt-4">FIRMAS</div>

<table class="firmas-principales">
    <tr>
        <!-- TRABAJADOR -->
        <td>
            <div class="firma-box">
                <div class="firma-linea"></div>
                <strong>{{ $descargo->firma_implicado ?? '[NOMBRE]' }}</strong><br>
                <small>Trabajador en descargos</small>
            </div>
        </td>

        <!-- GESTIÓN HUMANA -->
        <td>
            <div class="firma-box">
                <div class="firma-linea"></div>
                <strong>NANCY ELENA ROMERO NARVAEZ</strong><br>
                <small>Directora de Gestión Humana</small>
            </div>
        </td>
    </tr>
</table>
@if(!empty($descargo->testigos))
    <div class="title mt-4">TESTIGOS</div>

    <table class="firmas-testigos">
        <tr>
            @foreach($descargo->testigos as $testigo)
                <td>
                    <div class="firma-box">

                        <div class="firma-linea"></div>

                        <strong>
                            {{ strtoupper($testigo['nombre'] ?? '[NOMBRE]') }}
                        </strong><br>

                        <small>
                            {{ $testigo['cargo'] ?? '[CARGO]' }}
                        </small>

                    </div>
                </td>

                {{-- Máximo 3 por fila --}}
                @if(($loop->iteration % 3) == 0)
                    </tr><tr>
                @endif

            @endforeach
        </tr>
    </table>
@endif

    </div>
    <footer>
        <img src="{{ public_path('formato/footer.jpg') }}">
    </footer>
</body>
</html>