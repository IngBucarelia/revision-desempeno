<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsSpreadsheet;
use App\Models\Empleado;
use App\Models\Prorroga;
use Illuminate\Http\Request;
use Throwable;

class ProrrogaImportController extends Controller
{
    use ReadsSpreadsheet;

    /**
     * @var array<int, string>
     */
    private const REQUIRED_COLUMNS = [
        'codigo',
        'cedula',
        'inicio_prorroga',
        'vence_prorroga',
    ];

    public function showForm()
    {
        return redirect()->route('prorrogas.index', ['importar' => 1]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'archivo' => ['required', 'file', 'extensions:xlsx,csv', 'max:10240'],
        ], [
            'archivo.required' => 'Selecciona el archivo de Excel o CSV.',
            'archivo.file' => 'El archivo no se pudo leer. Inténtalo de nuevo.',
            'archivo.extensions' => 'El archivo debe tener formato .xlsx o .csv.',
            'archivo.max' => 'El archivo no puede superar los 10 MB.',
        ]);

        $archivo = $request->file('archivo');
        $extension = strtolower((string) $archivo->getClientOriginalExtension());

        try {
            $rows = $this->readSpreadsheetRows($archivo->getRealPath(), $extension);
        } catch (Throwable $e) {
            return $this->fail([
                'No se pudo leer el archivo. Verifica que sea un Excel (.xlsx) o CSV válido y que no esté dañado.',
            ]);
        }

        if (count($rows) < 2) {
            return $this->fail([
                'El archivo debe tener una fila de encabezados y al menos una fila con datos.',
            ]);
        }

        $headerRow = array_shift($rows);
        $map = $this->mapHeaders($headerRow, self::REQUIRED_COLUMNS);

        if ($map['missing'] !== []) {
            return $this->fail([
                'Faltan columnas obligatorias en el encabezado: ' . implode(', ', $map['missing']) . '.',
            ]);
        }

        $errors = [];
        $imported = 0;

        foreach ($rows as $offset => $row) {
            $rowNumber = $offset + 2;
            $record = [];

            foreach ($map['indexes'] as $key => $index) {
                $record[$key] = $row[$index] ?? null;
            }

            if ($this->rowIsEmpty($record)) {
                continue;
            }

            $result = $this->importRow($record, $rowNumber);

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                continue;
            }

            $imported++;
        }

        if ($errors !== []) {
            return redirect()
                ->route('prorrogas.index')
                ->with('import_errors', array_slice($errors, 0, 25))
                ->with('import_error_count', count($errors))
                ->with('import_imported', $imported)
                ->with('import_modal', true);
        }

        if ($imported === 0) {
            return $this->fail([
                'No se encontraron filas con datos para importar. Revisa que el archivo no esté vacío.',
            ]);
        }

        return redirect()
            ->route('prorrogas.index')
            ->with('success', "Se importaron {$imported} prórroga(s) correctamente.");
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array{error?: string, ok?: bool}
     */
    private function importRow(array $record, int $rowNumber): array
    {
        $codigo = strtoupper($this->normalizeString($record['codigo'] ?? null));

        if ($codigo === '') {
            return ['error' => "Fila {$rowNumber}: el código de la prórroga está vacío."];
        }

        $cedula = $this->normalizeString($record['cedula'] ?? null);

        if ($cedula === '') {
            return ['error' => "Fila {$rowNumber}: la cédula está vacía."];
        }

        if (! Empleado::where('codigo', $cedula)->exists()) {
            return ['error' => "Fila {$rowNumber}: la cédula {$cedula} no existe en empleados."];
        }

        $inicio = $this->parseDateValue($record['inicio_prorroga'] ?? null);

        if ($inicio === null) {
            return ['error' => "Fila {$rowNumber}: la fecha de inicio no es válida. Usa el formato AAAA-MM-DD."];
        }

        $vence = $this->parseDateValue($record['vence_prorroga'] ?? null);

        if ($vence === null) {
            return ['error' => "Fila {$rowNumber}: la fecha de vencimiento no es válida. Usa el formato AAAA-MM-DD."];
        }

        if ($vence < $inicio) {
            return ['error' => "Fila {$rowNumber}: la fecha de vencimiento no puede ser anterior al inicio."];
        }

        $existing = Prorroga::where('codigo', $codigo)->first();
        $preaviso = $this->parseBoolValue($record['preaviso'] ?? null);
        $estado = $this->parseBoolValue($record['estado'] ?? null);
        $causa = trim((string) ($record['causa_terminacion_contrato'] ?? ''));

        $attributes = [
            'cedula' => $cedula,
            'fecha_preaviso' => $this->parseDateValue($record['fecha_preaviso'] ?? null),
            'inicio_prorroga' => $inicio,
            'vence_prorroga' => $vence,
            'causa_terminacion_contrato' => $causa !== '' ? $causa : null,
        ];

        if ($preaviso !== null) {
            $attributes['preaviso'] = $preaviso ? 1 : 0;
        } elseif ($existing === null) {
            $attributes['preaviso'] = 0;
        }

        if ($estado !== null) {
            $attributes['estado'] = $estado ? 1 : 0;
        }

        try {
            Prorroga::updateOrCreate(['codigo' => $codigo], $attributes);
        } catch (Throwable $e) {
            return ['error' => "Fila {$rowNumber}: no se pudo guardar el registro ({$e->getMessage()})."];
        }

        return ['ok' => true];
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function fail(array $errors)
    {
        return redirect()
            ->route('prorrogas.index')
            ->with('import_errors', $errors)
            ->with('import_error_count', count($errors))
            ->with('import_imported', 0)
            ->with('import_modal', true);
    }
}
