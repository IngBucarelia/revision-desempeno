@extends('faltas_disciplinarias.pdf.layout')

@php
    $chargeData = $proceso->formulacion_cargos ?? [];
    $facts = preg_split('/\R+/', trim((string) $proceso->descripcion_falta)) ?: [];
    $facts = array_values(array_filter(array_map(
        static function ($fact): string {
            return trim((string) preg_replace(
                '/^\s*\d+[\.\)\-:]\s*/u',
                '',
                (string) $fact
            ));
        },
        $facts
    )));
    $hearingDate = \Illuminate\Support\Carbon::parse($proceso->fecha_citacion)->locale('es');
    $hearingTime = $proceso->hora_citacion
        ? \Illuminate\Support\Carbon::parse($proceso->hora_citacion)->format('g:i a')
        : 'hora por definir';
    $hearingTime = str_replace(
        ['am', 'pm'],
        ['a. m.', 'p. m.'],
        $hearingTime
    );
    $attachmentRoot = realpath(\Illuminate\Support\Facades\Storage::disk('local')->path(
        'anexos_disciplinarios/' . $proceso->getKey()
    ));
    $imageAttachments = [];
    $pdfAttachments = [];

    foreach ($chargeData['anexos'] ?? [] as $attachment) {
        $relativePath = (string) ($attachment['ruta'] ?? '');
        $path = realpath(\Illuminate\Support\Facades\Storage::disk('local')->path($relativePath));
        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

        if (
            $attachmentRoot !== false
            && $path !== false
            && str_starts_with($path, $attachmentRoot . DIRECTORY_SEPARATOR)
            && in_array($extension, ['jpg', 'jpeg', 'png'], true)
        ) {
            $imageAttachments[] = [
                'path' => $path,
            ];
        }

        if (
            $extension === 'pdf'
            || strtolower((string) ($attachment['mime'] ?? '')) === 'application/pdf'
        ) {
            $pdfAttachments[] = $attachment;
        }
    }
@endphp

@section('pdf_title', 'Citación a descargos y formulación de cargos')

@section('pdf_heading')
    <span style="display: none;">Documento de citación y formulación de cargos</span>
@endsection

@push('pdf_styles')
    .citation-letter p,
    .citation-formulation p,
    .citation-facts li {
        text-align: justify;
        word-spacing: normal;
        letter-spacing: normal;
    }

    .citation-letter {
        font-size: 11pt;
        line-height: 1.5;
    }

    .citation-letter p {
        margin: 0 0 10px;
    }

    .citation-date {
        margin-bottom: 19px !important;
    }

    .citation-recipient {
        margin-bottom: 18px;
    }

    .citation-subject {
        margin: 18px 0 12px;
        text-transform: none;
    }

    .citation-signature {
        margin-top: 18px;
        page-break-inside: avoid;
    }

    .citation-signature > p:first-child {
        margin-bottom: 0;
    }

    .citation-signature-image {
        display: block;
        width: 280px;
        height: 105px;
        max-width: 280px;
        margin: -8px 0 -36px -6px;
        object-fit: contain;
    }

    .citation-signature-identity {
        position: relative;
        margin-top: 0;
        line-height: 1.25;
    }

    .citation-copy {
        margin-top: 10px;
        font-size: 8.7pt;
    }

    .citation-annex {
        margin-top: 10px;
        font-weight: 700;
    }

    .citation-formulation {
        font-size: 11pt;
        line-height: 1.5;
        page-break-before: always;
    }

    .citation-formulation-title {
        margin: 0 0 21px;
        color: #164b2c;
        font-size: 15pt;
        font-weight: 700;
        text-align: center;
        text-transform: uppercase;
    }

    .citation-identity {
        width: 100%;
        margin: 0 0 22px;
        border-collapse: collapse;
    }

    .citation-identity td {
        padding: 5px 7px;
        border: 1px solid #8b978d;
        vertical-align: top;
    }

    .citation-identity-label {
        width: 31%;
        background: #edf5ef;
        color: #164b2c;
        font-weight: 700;
        text-transform: uppercase;
    }

    .citation-formulation-section {
        margin: 0 0 17px;
    }

    .citation-formulation-heading {
        margin: 0 0 8px;
        color: #164b2c;
        font-size: 10.5pt;
        font-weight: 700;
        text-transform: uppercase;
    }

    .citation-formulation p {
        margin: 0 0 9px;
    }

    .citation-facts {
        margin: 7px 0 0;
        padding-left: 23px;
    }

    .citation-facts li {
        margin-bottom: 8px;
        padding-left: 2px;
    }

    .citation-text-block {
        white-space: pre-line;
    }

    .citation-legal-note {
        margin-top: 16px;
        page-break-inside: avoid;
    }

    .citation-image-page {
        page-break-before: always;
        text-align: center;
        page-break-inside: avoid;
    }

    .citation-image-title {
        margin: 0 0 10px;
        color: #164b2c;
        font-size: 10.5pt;
        font-weight: 700;
        text-align: left;
    }

    .citation-image {
        display: block;
        width: auto;
        max-width: 100%;
        height: auto;
        max-height: 470px;
        margin: 0 auto;
        object-fit: contain;
    }
@endpush

@section('pdf_content')
    <div class="citation-letter">
        <p class="citation-date">
            El Pedral, Puerto Wilches,
            {{ now()->locale('es')->translatedFormat('F d \d\e Y') }}.
        </p>

        <div class="citation-recipient">
            Señor(a):<br>
            <strong>{{ mb_strtoupper((string) $proceso->nombre_trabajador) }}</strong><br>
            {{ $proceso->labor ?: 'Trabajador de la compañía' }}<br>
            E.S.M.
        </div>

        <p class="citation-subject">
            <strong>Asunto: Citación Diligencia de Descargos.</strong>
        </p>

        <p>
            Por medio de la presente comunicación nos permitimos citarlo(a) a una diligencia de
            descargos el día {{ $hearingDate->translatedFormat('d \d\e F \d\e Y') }} a las
            {{ $hearingTime }} en {{ $proceso->lugar_citacion ?: 'la oficina de Gestión Humana' }},
            para dar apertura al proceso disciplinario y ser escuchado(a) en diligencia de descargos,
            con el fin de dimensionar y establecer el presunto incumplimiento de las obligaciones
            y/o prohibiciones legales, contractuales y/o reglamentarias que le asisten como trabajador(a).
        </p>

        <p>
            Por consiguiente, con el fin de garantizarle su derecho al debido proceso dentro del
            proceso disciplinario adelantado, adjuntamos a esta comunicación el informe que contiene
            de manera clara y precisa la formulación de los cargos que le son imputados y las pruebas
            que se pretenden hacer valer, entre ellas el reporte de falta disciplinaria
            @if ($proceso->evidencias_adicionales)
                y los soportes relacionados en el anexo
            @endif
            .
        </p>

        <p>
            Así mismo, con el fin de garantizarle el derecho a la defensa y a la contradicción,
            le informamos que antes de celebrar la diligencia de descargos o, a más tardar, durante
            su desarrollo, podrá controvertir las pruebas que obren en su contra y aportar las que
            considere necesarias para sustentar su defensa. Dichas pruebas serán valoradas, harán
            parte integrante del proceso disciplinario y podrá presentarse acompañado(a) de dos
            testigos si lo desea.
        </p>

        <p>
            En caso de no comparecer en la fecha y hora señaladas en esta comunicación, y/o no
            aportar una excusa que justifique su inasistencia, se entenderá que renuncia a su
            derecho a rendir sus descargos, presentar su versión de los hechos y suministrar la
            información que permita determinar la ocurrencia de los mismos y su gravedad. La no
            concurrencia a la citación en la fecha, hora y lugar indicados podrá considerarse como
            una aceptación de los cargos, sin observaciones al respecto, una vez se verifique el
            cumplimiento del procedimiento legal aplicable al debido proceso.
        </p>

        <section class="citation-signature">
            <p>Atentamente,</p>
            @if ($citationSignaturePath ?? null)
                <img class="citation-signature-image" src="{{ $citationSignaturePath }}" alt="Firma">
            @endif
            <div class="citation-signature-identity" @if (empty($citationSignaturePath)) style="margin-top: 50px;" @endif>
                <strong>NANCY ELENA ROMERO NARVAEZ</strong><br>
                Directora de Gestión Humana
            </div>
            <div class="citation-copy">
                Copia: Sintrainagro - Seccional Puerto Wilches<br>
                Hoja de vida del trabajador
            </div>
            <p class="citation-annex">Anexo: Formulación de Cargos.</p>
        </section>
    </div>

    <div class="citation-formulation">
        <h1 class="citation-formulation-title">Formulación de Cargos</h1>

        <table class="citation-identity">
            <tr>
                <td class="citation-identity-label">Nombre del trabajador</td>
                <td>{{ mb_strtoupper((string) $proceso->nombre_trabajador) }}</td>
            </tr>
            <tr>
                <td class="citation-identity-label">Identificación</td>
                <td>{{ $proceso->numero_documento_trabajador }}</td>
            </tr>
            <tr>
                <td class="citation-identity-label">Labor</td>
                <td>{{ mb_strtoupper((string) ($proceso->labor ?: 'NO REGISTRADO')) }}</td>
            </tr>
        </table>

        <section class="citation-formulation-section">
            <h2 class="citation-formulation-heading">I. Hechos</h2>
            @if ($facts !== [])
                <ol class="citation-facts">
                    @foreach ($facts as $fact)
                        <li>{{ $fact }}</li>
                    @endforeach
                </ol>
            @else
                <p>No se registraron hechos en la formulación.</p>
            @endif
        </section>

        <section class="citation-formulation-section">
            <h2 class="citation-formulation-heading">II. Conclusión y evaluación preliminar de los hechos</h2>
            <p class="citation-text-block">
                {{ $chargeData['conclusion_preliminar'] ?? 'No se registró la conclusión preliminar.' }}
            </p>
            <p>
                Conforme a lo anterior, al trabajador se le imputan los siguientes presuntos
                incumplimientos de sus deberes, prohibiciones y obligaciones:
            </p>
        </section>

        <section class="citation-formulation-section">
            <h2 class="citation-formulation-heading">III. Fundamentos normativos y reglamentarios</h2>
            <p class="citation-text-block">
                {{ $chargeData['fundamentos_normativos'] ?? 'No se registraron fundamentos normativos.' }}
            </p>
        </section>

        <section class="citation-formulation-section">
            <h2 class="citation-formulation-heading">IV. Contrato de trabajo, perfil y obligaciones específicas</h2>
            <p class="citation-text-block">
                {{ ($chargeData['clausulas_contractuales'] ?? '') ?: 'No se registraron cláusulas adicionales.' }}
            </p>
        </section>

        <section class="citation-formulation-section">
            <h2 class="citation-formulation-heading">V. Pruebas y soportes</h2>
            <p class="citation-text-block">
                {{ $proceso->evidencias_adicionales ?: 'Reporte de falta disciplinaria adjunto al expediente.' }}
            </p>
            @if ($proceso->pdf_evidencia)
                <p>También se adjunta el archivo PDF de evidencia relacionado con el proceso.</p>
            @endif
            @if ($pdfAttachments !== [])
                <p><strong>Anexos PDF:</strong></p>
                <ul style="margin-top: 0; padding-left: 23px;">
                    @foreach ($pdfAttachments as $attachment)
                        <li>{{ $attachment['nombre'] ?? 'Archivo adjunto' }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($proceso->nombre_testigo)
                <p>
                    Testigo reportado: <strong>{{ $proceso->nombre_testigo }}</strong>
                    @if ($proceso->cargo_testigo)
                        · {{ $proceso->cargo_testigo }}
                    @endif
                </p>
            @endif
        </section>

        <p class="citation-legal-note">
            Lo anterior, sin perjuicio de cualquier otra falta contenida en la legislación laboral,
            el contrato de trabajo, el Reglamento Interno de Trabajo y las normativas de la compañía
            que posteriormente resulte demostrada dentro del proceso disciplinario adelantado.
        </p>

        <section class="citation-signature">
            <p>Atentamente,</p>
            @if ($citationSignaturePath ?? null)
                <img class="citation-signature-image" src="{{ $citationSignaturePath }}" alt="Firma">
            @endif
            <div class="citation-signature-identity" @if (empty($citationSignaturePath)) style="margin-top: 50px;" @endif>
                <strong>NANCY ELENA ROMERO NARVAEZ</strong><br>
                Directora de Gestión Humana
            </div>
            <div class="citation-copy">
                Copia: Sintrainagro - Seccional Puerto Wilches<br>
                Hoja de vida del trabajador
            </div>
        </section>
    </div>

    @foreach ($imageAttachments as $attachment)
        <section class="citation-image-page">
            <h2 class="citation-image-title">Anexo {{ $loop->iteration }}</h2>
            <img
                class="citation-image"
                src="{{ $attachment['path'] }}"
                alt="Anexo {{ $loop->iteration }}"
            >
        </section>
    @endforeach
@endsection
