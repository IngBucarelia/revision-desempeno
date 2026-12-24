<!DOCTYPE html>
<html lang="es">
<head>
    @php
        $laravelLog = $laravelLog ?? [
            'available' => false,
            'filename' => null,
            'modified_at' => null,
            'latest_entry_at' => null,
            'lines' => [],
        ];
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estado de Actualización</title>
    <style>
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: #f3f4f6;
            color: #111827;
            margin: 0;
            padding: 24px;
        }
        .card {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            padding: 24px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 16px;
            margin-bottom: 16px;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-error { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info, .badge-skipped { background: #e0f2fe; color: #075985; }
        .meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
            background: #f9fafb;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
        }
        .meta strong { display: block; color: #6b7280; font-size: 12px; text-transform: uppercase; }
        .step {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 10px;
        }
        .step-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            margin-bottom: 6px;
        }
        pre {
            margin: 0;
            background: #111827;
            color: #e5e7eb;
            padding: 10px;
            border-radius: 6px;
            font-size: 12px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
        }
        ul.files {
            margin: 8px 0 18px;
            padding-left: 20px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 13px;
        }
        .logs {
            margin-top: 22px;
            border-top: 1px solid #e5e7eb;
            padding-top: 18px;
        }
        .logs-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .logs-head h2 {
            margin: 0;
            font-size: 15px;
        }
        .logs-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 8px;
            margin-bottom: 10px;
            padding: 10px 12px;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            background: #eff6ff;
            color: #1e3a5f;
            font-size: 12px;
        }
        .logs-meta strong {
            display: block;
            margin-bottom: 2px;
            color: #1d4ed8;
            text-transform: uppercase;
        }
        .logs pre {
            max-height: 480px;
            overflow: auto;
            white-space: pre-wrap;
            line-height: 1.45;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div>
                <h1 style="margin: 0 0 4px; font-size: 20px;">Actualización del Servidor</h1>
                <div style="color: #4b5563; font-size: 14px;">{{ $result['message'] }}</div>
            </div>
            <span class="badge {{ $result['ok'] ? 'badge-ok' : 'badge-error' }}">
                {{ $result['ok'] ? 'COMPLETADO' : 'ERROR' }}
            </span>
        </div>

        <div class="meta">
            <div>
                <strong>Rama</strong>
                {{ $result['remote'] }}/{{ $result['branch'] }}
            </div>
            <div>
                <strong>Commit anterior</strong>
                {{ $result['before_commit'] ?? 'N/A' }}
            </div>
            <div>
                <strong>Commit actual</strong>
                {{ $result['after_commit'] ?? 'N/A' }}
            </div>
            <div>
                <strong>Fecha</strong>
                {{ $result['executed_at'] }}
            </div>
        </div>

        @if (!empty($result['changed_files']))
            <h2 style="font-size: 15px; margin: 0 0 6px;">Archivos actualizados ({{ count($result['changed_files']) }})</h2>
            <ul class="files">
                @foreach ($result['changed_files'] as $file)
                    <li>{{ $file }}</li>
                @endforeach
            </ul>
        @endif

        <h2 style="font-size: 15px; margin: 0 0 10px;">Detalle de pasos</h2>
        @foreach ($result['steps'] as $step)
            <div class="step">
                <div class="step-head">
                    <span>{{ $step['name'] }}</span>
                    <span class="badge badge-{{ $step['status'] }}">{{ strtoupper($step['status']) }}</span>
                </div>
                <pre>{{ $step['output'] }}</pre>
            </div>
        @endforeach

        <section class="logs" aria-labelledby="laravel-logs-title">
            <div class="logs-head">
                <h2 id="laravel-logs-title">Logs Laravel</h2>
                <span class="badge badge-info">Últimas 50 líneas</span>
            </div>

            @if ($laravelLog['available'])
                <div class="logs-meta">
                    <div>
                        <strong>Archivo</strong>
                        {{ $laravelLog['filename'] }}
                    </div>
                    <div>
                        <strong>Última modificación</strong>
                        {{ $laravelLog['modified_at'] }}
                    </div>
                    <div>
                        <strong>Última fecha registrada</strong>
                        {{ $laravelLog['latest_entry_at'] ?? 'Sin fecha identificable' }}
                    </div>
                </div>
                <pre>{{ implode(PHP_EOL, $laravelLog['lines']) }}</pre>
            @else
                <pre>No fue posible encontrar un archivo de log Laravel legible.</pre>
            @endif
        </section>
    </div>
</body>
</html>
