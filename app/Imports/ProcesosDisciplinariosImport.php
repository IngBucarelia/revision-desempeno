<?php

namespace App\Imports;

use App\Models\Empleado;
use App\Models\FaltaDisciplinaria;
use App\Models\MovimientoProceso;
use App\Support\DisciplinaryWorkflow;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProcesosDisciplinariosImport implements ToCollection, WithHeadingRow
{
    public array $noEncontrados = [];
    public array $errores = [];
    public int $importadas = 0;

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $fila = $index + 2;
            $documento = trim((string) ($row['numero_documento_trabajador'] ?? ''));

            if ($documento === '') {
                continue;
            }

            $empleado = Empleado::where('codigo', $documento)->first();

            if (!$empleado) {
                $trabajador = trim((string) ($row['nombre_trabajador'] ?? 'Sin nombre'));
                $this->noEncontrados[] = [
                    'documento' => $documento,
                    'trabajador' => $trabajador,
                ];
                $this->errores[] = "Fila {$fila}: el documento {$documento} ({$trabajador}) no existe en empleados.";
                continue;
            }

            $fechaFalta = $this->parseDate($row['fecha_falta'] ?? null);
            $fechaReporte = $this->parseDate($row['fecha_reporte'] ?? null) ?? $fechaFalta ?? now()->format('Y-m-d');

            if ($fechaFalta === null) {
                $this->errores[] = "Fila {$fila}: falta o tiene formato inválido la columna fecha_falta (use AAAA-MM-DD).";
                continue;
            }

            $descripcion = trim((string) ($row['descripcion_falta'] ?? ''));
            if ($descripcion === '') {
                $this->errores[] = "Fila {$fila}: la columna descripcion_falta es obligatoria.";
                continue;
            }

            $estadoRaw = $row['estado'] ?? 1;
            $estado = is_numeric($estadoRaw) && in_array((int) $estadoRaw, [0, 1, 2, 3, 4, 5, 6], true)
                ? (int) $estadoRaw
                : 1;

            $attributes = [
                'codigo' => trim((string) ($row['codigo'] ?? '')) ?: ($empleado->numero_contrato ?: '0'),
                'numero_documento_trabajador' => $documento,
                'nombre_trabajador' => trim((string) ($row['nombre_trabajador'] ?? '')) ?: $empleado->nombre,
                'tipo_falta' => trim((string) ($row['tipo_falta'] ?? '')) ?: null,
                'estado' => $estado,
                'fecha_reporte' => $fechaReporte,
                'hora_reporte' => $this->parseTime($row['hora_reporte'] ?? null),
                'fecha_falta' => $fechaFalta,
                'hora_falta' => $this->parseTime($row['hora_falta'] ?? null),
                'clase_falta' => trim((string) ($row['clase_falta'] ?? '')) ?: 'Sin clasificar',
                'labor' => trim((string) ($row['labor'] ?? '')) ?: ($empleado->labor ?: 'Sin labor'),
                'cantidad' => is_numeric($row['cantidad'] ?? null) ? (int) $row['cantidad'] : 0,
                'descripcion_falta' => $descripcion,
                'nombre_testigo' => trim((string) ($row['nombre_testigo'] ?? '')) ?: null,
                'cargo_testigo' => trim((string) ($row['cargo_testigo'] ?? '')) ?: null,
                'evidencias_adicionales' => trim((string) ($row['evidencias_adicionales'] ?? '')) ?: null,
                'comentarios_adicionales' => trim((string) ($row['comentarios_adicionales'] ?? '')) ?: null,
                'comentarios_gestion_humana' => trim((string) ($row['comentarios_gestion_humana'] ?? '')) ?: null,
                'pdf_evidencia' => trim((string) ($row['pdf_evidencia'] ?? '')) ?: null,
                'descargo' => $this->booleanFromText($row['descargo'] ?? ''),
                'llamado_atencion' => $this->booleanFromText($row['llamado_atencion'] ?? ''),
                'sancion' => $this->booleanFromText($row['sancion'] ?? ''),
                'terminacion_contrato' => $this->booleanFromText($row['terminacion_contrato'] ?? ''),
                'usuario_id' => $row['usuario_id'] ?? Auth::id(),
            ];

            if (DisciplinaryWorkflow::enabled()) {
                $attributes['workflow_version'] = DisciplinaryWorkflow::version();
            }

            $falta = FaltaDisciplinaria::create($attributes);

            if (Auth::id()) {
                MovimientoProceso::create([
                    'proceso_id' => $falta->id,
                    'codigo_proceso' => $falta->codigo ?? (string) $falta->id,
                    'usuario_id' => Auth::id(),
                    'accion' => 'Importación',
                    'fecha_hora' => now(),
                ]);
            }

            $this->importadas++;
        }
    }

    private function parseDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            if ($value instanceof Carbon || $value instanceof \DateTimeInterface) {
                return Carbon::instance($value)->format('Y-m-d');
            }

            if (is_numeric($value)) {
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value))->format('Y-m-d');
            }

            $text = trim((string) $value);
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $text, $matches)) {
                return Carbon::createFromFormat('Y-m-d', $matches[0])->format('Y-m-d');
            }

            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $text)) {
                return Carbon::createFromFormat('d/m/Y', $text)->format('Y-m-d');
            }

            return Carbon::parse($text)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseTime($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                $time = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value);
                return $time->format('H:i:s');
            }

            return Carbon::parse((string) $value)->format('H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function booleanFromText($value): int
    {
        return in_array(mb_strtolower(trim((string) $value)), ['1', 'sí', 'si', 'x', 'true'], true) ? 1 : 0;
    }
}
