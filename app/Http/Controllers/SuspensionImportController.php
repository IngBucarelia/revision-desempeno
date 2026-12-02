<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Suspension;
use App\Models\Empleado;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Carbon\Carbon;

class SuspensionImportController extends Controller
{
    public function index()
    {
        return view('suspensiones.import');
    }

    public function store(Request $request)
    {
        $request->validate([
            'archivo' => 'required|mimes:xlsx,xls'
        ]);

        $spreadsheet = IOFactory::load($request->file('archivo')->getPathname());
        $filas = $spreadsheet->getActiveSheet()->toArray();

        unset($filas[0]); // encabezados

        $insertados = 0;
        $saltados = 0;
        $errores = [];

        foreach ($filas as $i => $fila) {
            $filaExcel = $i + 2;

            try {
                // 1. Cédula obligatoria
                if (empty($fila[0])) {
                    throw new \Exception('Cédula vacía');
                }

                $cedula = trim($fila[0]);

                // 2. Empleado debe existir
                if (!Empleado::where('codigo', $cedula)->exists()) {
                    throw new \Exception('Empleado no existe');
                }

                // 3. Fechas válidas
                $fechaRegistro = $this->parseFecha($fila[2]);
                $fechaInicio   = $this->parseFecha($fila[3]);
                $fechaFin      = $this->parseFecha($fila[4]);

                if (!$fechaInicio || !$fechaFin) {
                    throw new \Exception('Fechas inválidas');
                }

                // 4. Validar orden fechas
                if ($fechaInicio > $fechaFin) {
                    throw new \Exception('Fecha inicio mayor que fecha fin');
                }

                // 5. Total días
                $totalDias = (int) $fila[5];
                if ($totalDias <= 0) {
                    throw new \Exception('Total de días inválido');
                }

                // 6. Duplicados
                $existe = Suspension::where('cedula', $cedula)
                    ->where('fecha_inicio', $fechaInicio)
                    ->where('fecha_fin', $fechaFin)
                    ->exists();

                if ($existe) {
                    throw new \Exception('Suspensión duplicada');
                }

                // 7. Insertar
                Suspension::create([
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

    private function parseFecha($valor)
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
