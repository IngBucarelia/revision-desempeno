<?php

namespace App\Http\Controllers;

use App\Models\Prorroga;
use App\Models\Empleado;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProrrogaImportController extends Controller
{
    public function showForm()
    {
        return view('prorrogas.importar');
    }

    public function import(Request $request)
    {
        $request->validate([
            'archivo' => 'required|mimes:xlsx,csv'
        ]);

        $archivo = $request->file('archivo');
        $extension = $archivo->getClientOriginalExtension();

        if ($extension === 'csv') {
            $data = array_map('str_getcsv', file($archivo));
        } else {
            $data = IOFactory::load($archivo)->getActiveSheet()->toArray();
        }

        if (count($data) < 2) {
            return back()->with('error', 'El archivo no contiene datos.');
        }

        $encabezado = array_map('trim', array_map('strtolower', $data[0]));
        unset($data[0]);

        $creados = 0;
        $actualizados = 0;
        $omitidos = 0;
        $errores = [];

        DB::beginTransaction();

        try {
            foreach ($data as $index => $fila) {

                $filaNumero = $index + 2; // Excel real

                if (count($fila) !== count($encabezado)) {
                    $errores[] = "Fila {$filaNumero}: número de columnas incorrecto";
                    $omitidos++;
                    continue;
                }

                $registro = array_combine($encabezado, $fila);

                if (empty($registro['codigo']) || empty($registro['cedula'])) {
                    $errores[] = "Fila {$filaNumero}: código o cédula vacíos";
                    $omitidos++;
                    continue;
                }

                // VALIDAR EXISTENCIA DEL EMPLEADO
                $empleadoExiste = Empleado::where('codigo', $registro['cedula'])->exists();

                if (!$empleadoExiste) {
                    $errores[] = "Fila {$filaNumero}: la cédula {$registro['cedula']} no existe en empleados";
                    $omitidos++;
                    continue;
                }

                $existe = Prorroga::where('codigo', $registro['codigo'])->exists();

                Prorroga::updateOrCreate(
                    ['codigo' => $registro['codigo']],
                    [
                        'cedula'                     => $registro['cedula'],
                        'preaviso'                   => $registro['preaviso'] ?? null,
                        'fecha_preaviso'             => $this->validarFecha($registro['fecha_preaviso'] ?? null),
                        'inicio_prorroga'            => $this->validarFecha($registro['inicio_prorroga'] ?? null),
                        'vence_prorroga'             => $this->validarFecha($registro['vence_prorroga'] ?? null),
                        'causa_terminacion_contrato' => $registro['causa_terminacion_contrato'] ?? null,
                    ]
                );

                $existe ? $actualizados++ : $creados++;
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error general: ' . $e->getMessage());
        }

        // GENERAR ARCHIVO DE ERRORES SI EXISTEN
        $archivoErrores = null;

        if (count($errores)) {
            $archivoErrores = 'errores_prorrogas_' . now()->format('Ymd_His') . '.txt';
            Storage::disk('public')->put($archivoErrores, implode(PHP_EOL, $errores));
        }

        return redirect()->route('prorrogas.importar.form')->with([
            'success' => 'Importación finalizada correctamente.',
            'resumen' => [
                'creados'      => $creados,
                'actualizados' => $actualizados,
                'omitidos'     => $omitidos,
            ],
            'archivoErrores' => $archivoErrores
        ]);
    }

    private function validarFecha($fecha)
    {
        if (empty($fecha)) {
            return null;
        }

        try {
            return date('Y-m-d', strtotime($fecha));
        } catch (\Exception $e) {
            return null;
        }
    }
}
