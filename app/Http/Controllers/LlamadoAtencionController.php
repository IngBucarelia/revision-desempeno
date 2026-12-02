<?php

namespace App\Http\Controllers;

use App\Models\ClaseFalta;
use Illuminate\Http\Request;
use App\Models\LlamadoAtencion;
use Illuminate\Support\Facades\Storage;
use App\Models\Empleado;
use Illuminate\Support\Facades\Auth;
use App\Models\MovimientoLlamado;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;




class LlamadoAtencionController extends Controller {
    
   public function index(Request $request)
        {
            $query = $request->input('search');

            $llamados = LlamadoAtencion::whereIn('estado', [1,3,4]) 
                        ->when($query, function ($q) use ($query) {
                            $q->where(function ($subquery) use ($query) {
                                $subquery->where('trabajador', 'LIKE', "%$query%")
                                        ->orWhere('codigo', 'LIKE', "%$query%")
                                        ->orWhere('fecha_notificacion', 'LIKE', "%$query%");
                            });
                        })
                        ->latest('fecha_notificacion')
                        ->paginate(5);

            if ($request->ajax()) {
                return view('llamados_atencion.index', compact('llamados'))->render();
            }

            return view('llamados_atencion.index', compact('llamados'));
        }


    public function create() {
        
        $clasesFalta = ClaseFalta::all();
        $jefe = User::whereIn('role_id', [4,5,7,10,11,13])->get();


        return view('llamados_atencion.create', ['clasesFalta' => $clasesFalta,'jefe' => $jefe]);
    }

   public function store(Request $request) 
{
    // 1. Validar todos los campos (incluyendo el nuevo select "jefe")
    $validatedData = $request->validate([
        'codigo' => 'required',
        'documento' => 'required',
        'trabajador' => 'required',
        'clase_falta' => 'required',
        'labor' => 'required',
        'fecha_notificacion' => 'required|date',
        'fecha_falta' => 'required|date',
        'asunto' => 'required',
        'descripcion_falta' => 'required',
        'observaciones' => 'nullable', 
        'documento_notificacion' => 'required',
        'nombre_notificacion' => 'required',
        'pdf_evidencia' => 'nullable|file|mimes:pdf|max:10240', 
        'cargo' => 'required',
        'estado' => 'nullable',
        'jefe' => 'required' // Agregado para procesar el select del formulario
    ]);

    // 2. Verificación de empleados (revisa si en tu BD el campo se llama 'codigo' o 'documento')
    $empleado = Empleado::where('codigo', $request->documento)->first();
    if (!$empleado) {
        return redirect()->route('empleados.create')->with('error', 'El número de documento del empleado no está registrado.');
    }

    $empleado2 = Empleado::where('codigo', $request->documento_notificacion)->first();
    if (!$empleado2) {
        return redirect()->route('empleados.create')->with('error', 'El número de documento de quien notifica no está registrado.');
    }

    // 3. Inicializar la variable $data con todo el Request
    $data = $request->all();

    // 4. Procesar el PDF
    if ($request->hasFile('pdf_evidencia')) {
        $pdf = $request->file('pdf_evidencia');
        $pdfName = time() . '_' . $pdf->getClientOriginalName();
        $pdf->move(public_path('storage/pdfs_llamados'), $pdfName);
        $data['pdf_evidencia'] = 'storage/pdfs_llamados/' . $pdfName;
    }

    // 5. Asignar usuario autenticado
    $data['usuario_id'] = Auth::id();   

    // 6. Crear el Llamado de Atención y capturar el objeto retornado de forma directa
    $llamado = LlamadoAtencion::create($data);

    // 7. Registrar el movimiento usando el ID exacto recien creado
    MovimientoLlamado::create([
        'llamado_id' => $llamado->id, 
        'codigo_llamado' => $llamado->id, 
        'usuario_id' => Auth::id(),
        'accion' => 'Creación',
        'fecha_hora' => Carbon::now(),
    ]);

    return redirect()->route('llamados_atencion.index')->with('success', 'Llamado de atención registrado correctamente.');
}
    

    public function edit($id) {
        $llamado = LlamadoAtencion::findOrFail($id);
        return view('llamados_atencion.edit', compact('llamado'));
    }

   public function update(Request $request, $id)
{
    $llamado = LlamadoAtencion::findOrFail($id);

    $request->validate([
        'documento' => 'required',
        'trabajador' => 'required',
        'clase_falta' => 'required',
        'labor' => 'required',
        'fecha_notificacion' => 'required|date',
        'fecha_falta' => 'required|date',
        'asunto' => 'required',
        'descripcion_falta' => 'required',
        'documento_notificacion' => 'required',
        'nombre_notificacion' => 'required',
        'pdf_evidencia' => 'nullable|mimes:pdf|max:5120',
        'cargo' => 'required',
    ]);

    // 🔴 IMPORTANTE
    $data = $request->except('pdf_evidencia');

    if ($request->hasFile('pdf_evidencia')) {

        if ($llamado->pdf_evidencia && file_exists(public_path($llamado->pdf_evidencia))) {
            unlink(public_path($llamado->pdf_evidencia));
        }

        $pdf = $request->file('pdf_evidencia');
        $pdfName = time() . '_' . $pdf->getClientOriginalName();
        $pdf->move(public_path('storage/pdfs_llamados'), $pdfName);

        $data['pdf_evidencia'] = 'storage/pdfs_llamados/' . $pdfName;
    }
    //dd($data);

    $llamado->update($data);

    MovimientoLlamado::create([
        'llamado_id' => $llamado->id,
        'codigo_llamado' => $llamado->codigo,
        'usuario_id' => Auth::id(),
        'accion' => 'Edición',
        'fecha_hora' => Carbon::now(),
    ]);

    return redirect()->route('llamados_atencion.index')
        ->with('success', 'Llamado de atención actualizado correctamente.');
}


    

   public function destroy($id)
    {
        $llamado = LlamadoAtencion::findOrFail($id);

        // Registrar el movimiento
        MovimientoLlamado::create([
            'llamado_id' => $llamado->id,
            'usuario_id' => Auth::id(),
            'codigo_llamado' => $llamado->codigo,
            'accion' => 'Desactivación',
            'fecha_hora' => Carbon::now()
        ]);

        // Cambiar estado en lugar de eliminar
        $llamado->estado = 0;
        $llamado->save();

        return redirect()->route('llamados_atencion.index')
                        ->with('success', 'Llamado de atención desactivado correctamente.');
    }

    public function buscar()
    {
        return view('llamados_atencion.buscar'); // Vista del formulario de búsqueda
    }

    public function buscarllamados(Request $request)
    {   
        $request->validate([
            'documento' => 'required|numeric'
        ]);

        $documento = $request->input('documento');
        $procesos = LlamadoAtencion::where('documento', $documento)->get();

        return view('llamados_atencion.listado', compact('procesos', 'documento'));
    }

    public function detalle($id)
    {
        $proceso = LlamadoAtencion::findOrFail($id);
        return view('llamados_atencion.detalle', compact('proceso'));
    }


  public function generarPDF($id)
{
    $proceso = LlamadoAtencion::findOrFail($id);

    /*
    |--------------------------------------------------------------------------
    | 1. BUSCAR EMPLEADO Y OBTENER ROL
    |--------------------------------------------------------------------------
    */
    $empleado = Empleado::where('codigo', $proceso->documento)->first();

    // Rol a mostrar en el PDF
    $rolEmpleado = $empleado->rol ?? 'Rol no registrado';

    /*
    |--------------------------------------------------------------------------
    | 2. GENERAR PDF PRINCIPAL (DomPDF)
    |--------------------------------------------------------------------------
    */
    $dompdf = Pdf::loadView(
        'llamados_atencion.pdf_llamado',
        compact('proceso', 'rolEmpleado') // 👈 SE ENVÍA AL BLADE
    )->setPaper('letter', 'portrait');

    $mainPdfContent = $dompdf->output();

    /*
    |--------------------------------------------------------------------------
    | 3. FUSIÓN CON FPDI
    |--------------------------------------------------------------------------
    */
    $finalPdf = new Fpdi();

    $mainPdfStream = fopen('php://memory', 'rb+');
    fwrite($mainPdfStream, $mainPdfContent);
    rewind($mainPdfStream);

    $mainPages = $finalPdf->setSourceFile($mainPdfStream);
    for ($i = 1; $i <= $mainPages; $i++) {
        $tplIdx = $finalPdf->importPage($i);
        $finalPdf->AddPage();
        $finalPdf->useTemplate($tplIdx);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. AGREGAR PDF DE EVIDENCIA (SI EXISTE) CON DESCOMPRESIÓN GHOSTSCRIPT
    |--------------------------------------------------------------------------
    */
    if ($proceso->pdf_evidencia && file_exists(public_path($proceso->pdf_evidencia))) {
        $evidenciaPath = public_path($proceso->pdf_evidencia);
        
        // Crear un archivo temporal con sufijo único
        $tempPath = storage_path('app/temp_evi_' . uniqid() . '.pdf');

        // Comando para descomprimir el PDF y bajarlo a especificación PDF 1.4 (compatible con FPDI)
        $cmd = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH -sOutputFile=" 
            . escapeshellarg($tempPath) . " " 
            . escapeshellarg($evidenciaPath);
        
        exec($cmd);

        // Si Ghostscript logró crear el archivo compatible, usamos ese; si no, intentamos con el original
        $archivoAProcesar = file_exists($tempPath) && filesize($tempPath) > 0 
            ? $tempPath 
            : $evidenciaPath;

        try {
            $eviPages = $finalPdf->setSourceFile($archivoAProcesar);

            for ($i = 1; $i <= $eviPages; $i++) {
                $tplIdx = $finalPdf->importPage($i);
                $finalPdf->AddPage();
                $finalPdf->useTemplate($tplIdx);
            }
        } catch (\Exception $e) {
            Log::error("Error al adjuntar evidencia PDF con FPDI: " . $e->getMessage());
        } finally {
            // Eliminar el archivo temporal inmediatamente después de procesarlo
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 5. MOSTRAR PDF EN NAVEGADOR
    |--------------------------------------------------------------------------
    */
    return response(
        $finalPdf->Output('I', "Falta_{$proceso->codigo}.pdf")
    )->header('Content-Type', 'application/pdf');
}
        //controller de recibido del llamado 

        public function formRecibido($id)
        {
            $llamado = LlamadoAtencion::findOrFail($id);

            return view('llamados_atencion.recibido', compact('llamado'));
        }


        public function storeRecibido(Request $request, $id)
        {
            $request->validate([
                'pdf_recibido' => 'required|mimes:pdf|max:2048',
            ]);

            $llamado = LlamadoAtencion::findOrFail($id);

            if ($request->hasFile('pdf_recibido')) {
                $pdf = $request->file('pdf_recibido');
                $name = 'recibido_' . time() . '_' . $pdf->getClientOriginalName();
                $pdf->move(public_path('storage/recibidos'), $name);

                $llamado->pdf_recibido = 'storage/recibidos/' . $name;
                $llamado->estado = 4; // RECIBIDO CONFIRMADO
                $llamado->save();
            }

            return redirect()
                ->route('llamados_atencion.index')
                ->with('success', 'Recibido cargado y confirmado correctamente.');
        }


    public function reporte(Request $request)
{
    $query = \App\Models\LlamadoAtencion::query();

    // Filtro por fecha usando 'fecha_notificacion' o 'fecha_falta'
    if($request->fecha_inicio && $request->fecha_fin){
        $query->whereBetween(
            'fecha_falta', 
            [$request->fecha_inicio, $request->fecha_fin]
        );
    }

    // Filtro por estado (Pendiente, Firmado, etc.)
    if($request->firma_notificacion){
        $query->where('firma_notificacion', $request->firma_notificacion);
    }

    // Ordenamos por la fecha de la falta más reciente
    // Cargamos la relación del jefe para mostrar quién reportó si es necesario
    $registros = $query->with('jefeUsuario')
                       ->orderByDesc('fecha_falta')
                       ->paginate(10);

    return view(
        'llamados_atencion.reporte', 
        compact('registros')
    );
}

public function generarPdfSeleccion(Request $request)
{
    $ids = $request->ids;

    if(!$ids){
        return back()->with('error', 'No seleccionaste registros para el PDF');
    }

    // Obtenemos los llamados seleccionados
    $registros = \App\Models\LlamadoAtencion::whereIn('id', $ids)
                                            ->with('jefeUsuario')
                                            ->get();

    // Cargamos la vista múltiple específica para llamados
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
        'llamados_atencion.pdf_multiple', 
        compact('registros')
    );

    return $pdf->stream('reporte_llamados_atencion.pdf');
}





}
 
