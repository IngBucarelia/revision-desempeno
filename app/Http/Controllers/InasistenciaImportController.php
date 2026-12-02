<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inasistencia;
use App\Models\Empleado;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Carbon\Carbon;

class InasistenciaImportController extends Controller
{
    public function index()
    {
        return view('inasistencias.import');
    }

    public function store(Request $request)
    {
        $request->validate([
            'archivo' => 'required|mimes:xlsx,xls'
        ]);

        $spreadsheet = IOFactory::load($request->file('archivo')->getPathname());
        $hoja = $spreadsheet->getActiveSheet();
        $filas = $hoja->toArray();

        unset($filas[0]); // encabezados

        $errores = [];
        $insertados = 0;
        $saltados = 0;

        foreach ($filas as $index => $fila) {
            $filaExcel = $index + 2;

            try {
                // 1. Cédula obligatoria
                if (empty($fila[0])) {
                    throw new \Exception('Cédula vacía');
                }

                $cedula = trim($fila[0]);

                // 2. Empleado existe
                if (!Empleado::where('codigo', $cedula)->exists()) {
                    throw new \Exception('Empleado no existe');
                }

                // 3. Fechas
                $fechaRegistro = $this->fecha($fila[2]);
                $fechaInicio   = $this->fecha($fila[3]);
                $fechaFin      = $this->fecha($fila[4]);

                if (!$fechaInicio || !$fechaFin) {
                    throw new \Exception('Fechas inválidas');
                }

                // 4. Orden fechas
                if ($fechaInicio > $fechaFin) {
                    throw new \Exception('Fecha inicio mayor a fecha fin');
                }

                // 5. Total días
                $totalDias = (int) $fila[5];
                if ($totalDias <= 0) {
                    throw new \Exception('Total de días inválido');
                }

                // 6. Duplicados
                $existe = Inasistencia::where('cedula', $cedula)
                    ->where('fecha_inicio', $fechaInicio)
                    ->where('fecha_fin', $fechaFin)
                    ->exists();

                if ($existe) {
                    throw new \Exception('Inasistencia duplicada');
                }

                // 7. Insertar
                Inasistencia::create([
                    'cedula'         => $cedula,
                    'codigo_falta'   => trim($fila[1]),
                    'fecha_registro' => $fechaRegistro,
                    'fecha_inicio'   => $fechaInicio,
                    'fecha_fin'      => $fechaFin,
                    'total_dias'     => $totalDias,
                ]);

                $insertados++;

            } catch (\Exception $e) {
                $saltados++;
                $errores[] = "Fila {$filaExcel}: {$e->getMessage()}";
            }
        }

        return back()->with([
            'success' => "Proceso finalizado. Insertados: {$insertados}, Saltados: {$saltados}",
            'errores' => $errores
        ]);
    }

    private function fecha($valor)
    {
        if (!$valor) return null;

        if (is_numeric($valor)) {
            return Carbon::instance(
                \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($valor)
            )->format('Y-m-d');
        }

        try {
            return Carbon::parse($valor)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
}
