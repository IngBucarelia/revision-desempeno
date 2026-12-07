<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsSpreadsheet;
use App\Models\Empleado;
use App\Models\inasistencia as Inasistencia;
use Illuminate\Http\Request;
use Throwable;

class InasistenciaImportController extends Controller
{
    use ReadsSpreadsheet;

    /**
     * @var array<int, string>
     */
    private const REQUIRED_COLUMNS = [
        'cedula',
        'codigo_falta',
        'fecha_registro',
        'fecha_inicio',
        'fecha_fin',
    ];

    public function index()
    {
        return redirect()->route('inasistencias.index', ['importar' => 1]);
    }

    public function store(Request $request)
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
                ->route('inasistencias.index')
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
            ->route('inasistencias.index')
            ->with('success', "Se importaron {$imported} inasistencia(s) correctamente.");
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array{error?: string, ok?: bool}
     */
    private function importRow(array $record, int $rowNumber): array
    {
        $cedula = $this->normalizeString($record['cedula'] ?? null);

        if ($cedula === '') {
            return ['error' => "Fila {$rowNumber}: la cédula está vacía."];
        }

        if (! Empleado::where('codigo', $cedula)->exists()) {
            return ['error' => "Fila {$rowNumber}: la cédula {$cedula} no existe en empleados."];
        }

        $codigoFalta = $this->normalizeString($record['codigo_falta'] ?? null);

        if ($codigoFalta === '') {
            return ['error' => "Fila {$rowNumber}: el código de la falta está vacío."];
        }

        $fechaRegistro = $this->parseDateValue($record['fecha_registro'] ?? null);

        if ($fechaRegistro === null) {
            return ['error' => "Fila {$rowNumber}: la fecha de registro no es válida. Usa el formato AAAA-MM-DD."];
        }

        $fechaInicio = $this->parseDateValue($record['fecha_inicio'] ?? null);

        if ($fechaInicio === null) {
            return ['error' => "Fila {$rowNumber}: la fecha de inicio no es válida. Usa el formato AAAA-MM-DD."];
        }

        $fechaFin = $this->parseDateValue($record['fecha_fin'] ?? null);

        if ($fechaFin === null) {
            return ['error' => "Fila {$rowNumber}: la fecha fin no es válida. Usa el formato AAAA-MM-DD."];
        }

        if ($fechaInicio > $fechaFin) {
            return ['error' => "Fila {$rowNumber}: la fecha de inicio no puede ser posterior a la fecha fin."];
        }

        $totalDias = (int) $this->normalizeString($record['total_dias'] ?? null);

        if ($totalDias <= 0) {
            $totalDias = (int) ((strtotime($fechaFin) - strtotime($fechaInicio)) / 86400) + 1;
        }

        if ($totalDias <= 0) {
            return ['error' => "Fila {$rowNumber}: el total de días no es válido."];
        }

        $duplicada = Inasistencia::where('cedula', $cedula)
            ->where('estado', 1)
            ->where('fecha_inicio', $fechaInicio)
            ->where('fecha_fin', $fechaFin)
            ->exists();

        if ($duplicada) {
            return ['error' => "Fila {$rowNumber}: ya existe una inasistencia activa para la cédula {$cedula} con ese mismo periodo."];
        }

        $estado = $this->parseBoolValue($record['estado'] ?? null);

        $attributes = [
            'cedula' => $cedula,
            'codigo_falta' => $codigoFalta,
            'fecha_registro' => $fechaRegistro,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'total_dias' => $totalDias,
            'estado' => $estado === null ? 1 : ($estado ? 1 : 0),
        ];

        try {
            Inasistencia::create($attributes);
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
            ->route('inasistencias.index')
            ->with('import_errors', $errors)
            ->with('import_error_count', count($errors))
            ->with('import_imported', 0)
            ->with('import_modal', true);
    }
}
