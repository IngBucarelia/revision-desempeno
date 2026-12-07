<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class EmpleadoImportController extends Controller
{
    /**
     * Columnas que debe traer el archivo para poder procesar cada fila.
     *
     * @var array<int, string>
     */
    private const REQUIRED_COLUMNS = ['codigo', 'nombre', 'fecha_ingreso', 'labor'];

    /**
     * Encabezados de la plantilla descargable.
     *
     * @var array<int, string>
     */
    private const TEMPLATE_HEADERS = [
        'codigo',
        'nombre',
        'fecha_ingreso',
        'labor',
        'rol',
        'periodo_prueba',
        'numero_contrato',
        'correo',
        'telefono',
        'estado_civil',
        'fecha_terminacion',
        'id_jefe',
        'estado',
    ];

    public function showForm()
    {
        return redirect()->route('empleados.index', ['importar' => 1]);
    }

    public function plantilla()
    {
        $headers = self::TEMPLATE_HEADERS;

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            // BOM para que Excel reconozca UTF-8 al abrir el CSV.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '');
            fclose($out);
        }, 'plantilla_empleados.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
            $rows = $this->readRows($archivo->getRealPath(), $extension);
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
        $headerIndexes = [];

        foreach ($headerRow as $index => $label) {
            $key = $this->normalizeHeader($label);

            if ($key !== '' && ! isset($headerIndexes[$key])) {
                $headerIndexes[$key] = $index;
            }
        }

        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, array_keys($headerIndexes)));

        if ($missing !== []) {
            return $this->fail([
                'Faltan columnas obligatorias en el encabezado: ' . implode(', ', $missing) . '.',
            ]);
        }

        $errors = [];
        $imported = 0;

        foreach ($rows as $offset => $row) {
            $rowNumber = $offset + 2; // +2: encabezado + índice base 0
            $record = [];

            foreach ($headerIndexes as $key => $index) {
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
                ->route('empleados.index')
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
            ->route('empleados.index')
            ->with('success', "Se importaron {$imported} empleado(s) correctamente.");
    }

    /**
     * Procesa una fila y devuelve el error encontrado o el resultado exitoso.
     *
     * @param  array<string, mixed>  $record
     * @return array{error?: string, ok?: bool}
     */
    private function importRow(array $record, int $rowNumber): array
    {
        $codigo = $this->normalizeString($record['codigo'] ?? null);

        if ($codigo === '') {
            return ['error' => "Fila {$rowNumber}: el código (cédula) está vacío."];
        }

        $nombre = trim((string) ($record['nombre'] ?? ''));

        if ($nombre === '') {
            return ['error' => "Fila {$rowNumber}: el nombre está vacío."];
        }

        $fechaIngreso = $this->parseDate($record['fecha_ingreso'] ?? null);

        if ($fechaIngreso === null) {
            return ['error' => "Fila {$rowNumber}: la fecha de ingreso no es válida. Usa el formato AAAA-MM-DD."];
        }

        $labor = trim((string) ($record['labor'] ?? ''));

        if ($labor === '') {
            return ['error' => "Fila {$rowNumber}: el cargo / labor está vacío."];
        }

        $telefono = $this->normalizeString($record['telefono'] ?? null);
        $estadoCivil = trim((string) ($record['estado_civil'] ?? ''));
        $correo = trim((string) ($record['correo'] ?? ''));
        $rol = trim((string) ($record['rol'] ?? ''));
        $numeroContrato = trim((string) ($record['numero_contrato'] ?? ''));
        $periodoPrueba = $this->parseDate($record['periodo_prueba'] ?? null);
        $fechaTerminacion = $this->parseDate($record['fecha_terminacion'] ?? null);
        $estado = $this->parseEstado($record['estado'] ?? null);

        if ($estado === false) {
            return ['error' => "Fila {$rowNumber}: el estado debe ser 1 (activo) o 0 (inactivo)."];
        }

        if ($correo !== '') {
            $correoOcupado = Empleado::query()
                ->where('correo', $correo)
                ->where('codigo', '<>', $codigo)
                ->exists();

            if ($correoOcupado) {
                return ['error' => "Fila {$rowNumber}: el correo {$correo} ya está registrado en otro empleado."];
            }
        }

        $existing = Empleado::query()->where('codigo', $codigo)->first();

        $attributes = [
            'nombre' => $nombre,
            'fecha_ingreso' => $fechaIngreso,
            'labor' => $labor,
        ];

        // Campos NOT NULL: en registros nuevos se envían aunque queden vacíos.
        if ($telefono !== '' || $existing === null) {
            $attributes['telefono'] = $telefono;
        }

        if ($estadoCivil !== '' || $existing === null) {
            $attributes['estado_civil'] = $estadoCivil;
        }

        // El correo es único: se envía null cuando está vacío para no chocar con otros registros.
        if ($correo !== '') {
            $attributes['correo'] = $correo;
        } elseif ($existing === null) {
            $attributes['correo'] = null;
        }

        if ($rol !== '') {
            $attributes['rol'] = $rol;
        }

        if ($numeroContrato !== '') {
            $attributes['numero_contrato'] = $numeroContrato;
        }

        if ($periodoPrueba !== null) {
            $attributes['periodo_prueba'] = $periodoPrueba;
        }

        if ($fechaTerminacion !== null) {
            $attributes['fecha_terminacion'] = $fechaTerminacion;
        }

        if ($estado !== null) {
            $attributes['estado'] = $estado;
        }

        $jefeRaw = $this->normalizeString($record['id_jefe'] ?? null);

        if ($jefeRaw !== '') {
            $jefe = is_numeric($jefeRaw)
                ? Empleado::query()->where('id', $jefeRaw)->orWhere('codigo', $jefeRaw)->first()
                : Empleado::query()->where('codigo', $jefeRaw)->first();

            if ($jefe === null) {
                return ['error' => "Fila {$rowNumber}: el jefe inmediato {$jefeRaw} no existe. Usa el ID o la cédula de un empleado registrado."];
            }

            if ($jefe->codigo === $codigo) {
                return ['error' => "Fila {$rowNumber}: un empleado no puede ser su propio jefe inmediato."];
            }

            $attributes['id_jefe'] = $jefe->id;
        }

        try {
            DB::transaction(function () use ($codigo, $attributes) {
                Empleado::updateOrCreate(['codigo' => $codigo], $attributes);
            });
        } catch (Throwable $e) {
            return ['error' => "Fila {$rowNumber}: no se pudo guardar el registro ({$e->getMessage()})."];
        }

        return ['ok' => true];
    }

    /**
     * Lee las filas del archivo subido (CSV o XLSX).
     *
     * @return array<int, array<int, mixed>>
     */
    private function readRows(string $path, string $extension): array
    {
        if ($extension === 'csv') {
            $content = file_get_contents($path);

            if ($content === false) {
                throw new \RuntimeException('No se pudo leer el archivo.');
            }

            if (! mb_check_encoding($content, 'UTF-8')) {
                $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
            }

            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
            $lines = preg_split('/\r\n|\n|\r/', trim($content)) ?: [];

            if ($lines === []) {
                return [];
            }

            $first = $lines[0];
            $delimiter = ',';

            if (substr_count($first, ';') > substr_count($first, ',')) {
                $delimiter = ';';
            } elseif (substr_count($first, "\t") > substr_count($first, ',')) {
                $delimiter = "\t";
            }

            $rows = [];

            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }

                $rows[] = str_getcsv($line, $delimiter, '"', '');
            }

            return $rows;
        }

        return IOFactory::load($path)
            ->getActiveSheet()
            ->toArray(null, true, false, false);
    }

    /**
     * Normaliza un encabezado para tolerar mayúsculas, tildes y espacios.
     */
    private function normalizeHeader(mixed $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) $value)) ?? '';
        $value = Str::ascii($value);
        $value = strtolower($value);
        $value = preg_replace('/[\s.\-]+/', '_', $value) ?? $value;

        return trim($value, '_');
    }

    /**
     * Convierte el valor de una celda a texto sin notación científica.
     */
    private function normalizeString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return floor($value) === $value
                ? number_format($value, 0, '', '')
                : rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        }

        return trim((string) $value);
    }

    /**
     * Convierte fechas de Excel (serial), AAAA-MM-DD o DD/MM/AAAA a AAAA-MM-DD.
     */
    private function parseDate(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 59) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable $e) {
                // Continúa con la interpretación como texto.
            }
        }

        $text = trim((string) $value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd/m/y', 'd-m-y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $text);

            if ($date !== false && $date->format($format) === $text) {
                return $date->format('Y-m-d');
            }
        }

        $timestamp = strtotime($text);

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }

    /**
     * Interpreta el estado: 1/0, activo/inactivo, si/no.
     *
     * @return int|false|null 1, 0, null cuando no viene y false cuando es inválido.
     */
    private function parseEstado(mixed $value): int|false|null
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $text = strtolower(trim((string) $value));

        if (in_array($text, ['1', 'activo', 'activa', 'si', 'sí', 'true'], true)) {
            return 1;
        }

        if (in_array($text, ['0', 'inactivo', 'inactiva', 'no', 'false'], true)) {
            return 0;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function rowIsEmpty(array $record): bool
    {
        foreach ($record as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function fail(array $errors)
    {
        return redirect()
            ->route('empleados.index')
            ->with('import_errors', $errors)
            ->with('import_error_count', count($errors))
            ->with('import_imported', 0)
            ->with('import_modal', true);
    }
}
