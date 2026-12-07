<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

trait ReadsSpreadsheet
{
    /**
     * Lee las filas del archivo (CSV o XLSX) sin interpretar los encabezados.
     *
     * @return array<int, array<int, mixed>>
     */
    protected function readSpreadsheetRows(string $path, string $extension): array
    {
        if (strtolower($extension) === 'csv') {
            return $this->readCsvRows($path);
        }

        return IOFactory::load($path)
            ->getActiveSheet()
            ->toArray(null, true, false, false);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readCsvRows(string $path): array
    {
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

    /**
     * Normaliza un encabezado para tolerar mayúsculas, tildes y espacios.
     */
    protected function normalizeHeader(mixed $value): string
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
    protected function normalizeString(mixed $value): string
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
    protected function parseDateValue(mixed $value): ?string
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
     * Interpreta valores booleanos habituales (1/0, sí/no, activo/inactivo).
     */
    protected function parseBoolValue(mixed $value): ?bool
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $text = strtolower(trim((string) $value));

        if (in_array($text, ['1', 'si', 'sí', 'true', 'activo', 'activa', 'x'], true)) {
            return true;
        }

        if (in_array($text, ['0', 'no', 'false', 'inactivo', 'inactiva'], true)) {
            return false;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    protected function rowIsEmpty(array $record): bool
    {
        foreach ($record as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @param  array<int, string>  $required
     * @return array{indexes: array<string, int>, missing: array<int, string>}
     */
    protected function mapHeaders(array $headerRow, array $required): array
    {
        $indexes = [];

        foreach ($headerRow as $index => $label) {
            $key = $this->normalizeHeader($label);

            if ($key !== '' && ! isset($indexes[$key])) {
                $indexes[$key] = $index;
            }
        }

        return [
            'indexes' => $indexes,
            'missing' => array_values(array_diff($required, array_keys($indexes))),
        ];
    }
}
