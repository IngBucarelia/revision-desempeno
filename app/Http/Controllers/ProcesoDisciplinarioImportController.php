<?php

namespace App\Http\Controllers;

use App\Imports\ProcesosDisciplinariosImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcesoDisciplinarioImportController extends Controller
{
    /**
     * Encabezados de la plantilla descargable para faltas disciplinarias.
     *
     * @var array<int, string>
     */
    private const TEMPLATE_HEADERS = [
        'codigo',
        'numero_documento_trabajador',
        'nombre_trabajador',
        'tipo_falta',
        'clase_falta',
        'labor',
        'fecha_reporte',
        'hora_reporte',
        'fecha_falta',
        'hora_falta',
        'cantidad',
        'descripcion_falta',
        'nombre_testigo',
        'cargo_testigo',
        'evidencias_adicionales',
        'comentarios_adicionales',
        'comentarios_gestion_humana',
        'descargo',
        'llamado_atencion',
        'sancion',
        'terminacion_contrato',
        'estado',
    ];

    public function showForm()
    {
        return redirect()->route('faltas_disciplinarias.index', ['importar' => 1]);
    }

    public function plantilla()
    {
        $headers = self::TEMPLATE_HEADERS;

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '');
            fputcsv($out, [
                '1',
                '12345678',
                'JUAN PEREZ',
                'Leve',
                'Calidad de Labor',
                'Operario',
                date('Y-m-d'),
                '08:30',
                date('Y-m-d'),
                '07:45',
                '1',
                'Incumplimiento de procedimiento en labor asignada.',
                'MARIA GOMEZ',
                'Supervisora',
                '',
                '',
                '',
                '0',
                '0',
                '0',
                '0',
                '1',
            ], ',', '"', '');
            fclose($out);
        }, 'plantilla_faltas_disciplinarias.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'archivo' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:10240'],
            ],
            [
                'archivo.required' => 'Selecciona el archivo Excel o CSV.',
                'archivo.file' => 'El archivo no se pudo leer. Inténtalo de nuevo.',
                'archivo.extensions' => 'El archivo debe tener formato .xlsx, .xls o .csv.',
                'archivo.max' => 'El archivo no puede superar los 10 MB.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('faltas_disciplinarias.index', ['importar' => 1])
                ->with('import_errors', $validator->errors()->all())
                ->with('import_error_count', $validator->errors()->count())
                ->with('import_imported', 0);
        }

        try {
            $import = new ProcesosDisciplinariosImport();
            Excel::import($import, $request->file('archivo'));
        } catch (Throwable $e) {
            return redirect()
                ->route('faltas_disciplinarias.index', ['importar' => 1])
                ->with('import_errors', ['No se pudo procesar el archivo: ' . $e->getMessage()])
                ->with('import_error_count', 1)
                ->with('import_imported', 0);
        }

        if (count($import->errores) > 0) {
            return redirect()
                ->route('faltas_disciplinarias.index', ['importar' => 1])
                ->with('import_errors', array_slice($import->errores, 0, 20))
                ->with('import_error_count', count($import->errores))
                ->with('import_imported', $import->importadas);
        }

        return redirect()
            ->route('faltas_disciplinarias.index')
            ->with('success', "Se importaron {$import->importadas} falta(s) disciplinaria(s) correctamente.");
    }
}
