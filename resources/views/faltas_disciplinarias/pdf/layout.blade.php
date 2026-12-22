<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>@yield('pdf_title', $documento_titulo ?? 'Documento disciplinario')</title>
    <style>
        @page {
            size: letter portrait;
            margin: 132px 34px 132px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1f2937;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5pt;
            line-height: 1.45;
        }

        .pdf-header,
        .pdf-footer {
            position: fixed;
            left: 0;
            right: 0;
            width: 100%;
        }

        .pdf-header {
            top: -120px;
            height: 112px;
        }

        .pdf-footer {
            bottom: -120px;
            height: 112px;
        }

        .pdf-header img,
        .pdf-footer img {
            display: block;
            width: 100%;
            height: 112px;
        }

        .pdf-document {
            width: 100%;
        }

        .pdf-document-title {
            margin: 0 0 14px;
            color: #164b2c;
            font-size: 16pt;
            font-weight: 700;
            line-height: 1.2;
            text-align: center;
            text-transform: uppercase;
        }

        .pdf-meta {
            width: 100%;
            margin: 0 0 16px;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .pdf-meta td {
            padding: 4px 6px;
            border: 1px solid #a7b4aa;
            vertical-align: top;
        }

        .pdf-meta-label {
            width: 18%;
            background: #edf5ef;
            color: #164b2c;
            font-weight: 700;
        }

        .pdf-section {
            margin-bottom: 14px;
        }

        .pdf-section-title {
            margin: 12px 0 7px;
            padding: 5px 7px;
            background: #dceadf;
            color: #164b2c;
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .pdf-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }

        .pdf-table th,
        .pdf-table td {
            padding: 5px 6px;
            border: 1px solid #8b978d;
            vertical-align: top;
        }

        .pdf-table th {
            background: #edf5ef;
            color: #164b2c;
            text-align: left;
        }

        .pdf-keep {
            page-break-inside: avoid;
        }

        .pdf-page-break {
            page-break-after: always;
        }

        @stack('pdf_styles')
    </style>
</head>
<body>
    <header class="pdf-header">
        <img
            src="{{ public_path($documento_header ?? 'formato/header.jpg') }}"
            alt="Palmas Oleaginosas Bucarelia S.A.S."
        >
    </header>

    <footer class="pdf-footer">
        <img
            src="{{ public_path($documento_footer ?? 'formato/footer.jpg') }}"
            alt="Información corporativa"
        >
    </footer>

    <main class="pdf-document">
        @hasSection('pdf_heading')
            @yield('pdf_heading')
        @else
            <h1 class="pdf-document-title">@yield('pdf_title', $documento_titulo ?? 'Documento disciplinario')</h1>

            <table class="pdf-meta">
                <tr>
                    <td class="pdf-meta-label">Proceso</td>
                    <td>{{ $documento_codigo ?? ($proceso->codigo ?? 'Sin código') }}</td>
                    <td class="pdf-meta-label">Trabajador</td>
                    <td>{{ $proceso->nombre_trabajador ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="pdf-meta-label">Documento</td>
                    <td>{{ $proceso->numero_documento_trabajador ?? '—' }}</td>
                    <td class="pdf-meta-label">Versión</td>
                    <td>{{ $documento_version ?? 'Vista previa' }}</td>
                </tr>
            </table>
        @endif

        @yield('pdf_content')
    </main>
</body>
</html>
