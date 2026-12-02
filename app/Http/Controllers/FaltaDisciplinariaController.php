<?php

namespace App\Http\Controllers;

use App\Models\ClaseFalta;
use Illuminate\Http\Request;
use App\Models\FaltaDisciplinaria;
use App\Models\Empleado;
use Illuminate\Support\Facades\Log;
use App\Models\MovimientoProceso;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use App\Mail\CustomEmail;



use Illuminate\Support\Facades\Mail;
use App\Mail\FaltaDisciplinariaCreada;
use App\Models\Descargo;
use Illuminate\Support\Facades\DB;

class FaltaDisciplinariaController extends Controller {

    protected $preguntas = [
        1 => "¿Cuál es su fecha de ingreso a la compañía y que cargo desempeña en la actualidad?",
        2 => "¿Conoce usted el Reglamento de Trabajo de Palmas Oleaginosas Bucarelia S.A.S?",
        3 => "¿Conoce sus obligaciones contenidas en el contrato de trabajo?",
        4 => "¿Participo de la jornada de reinducción realizada 20 de Mayo de 2025?",
        5 => "¿Asistió usted a laborar el día 28 de Junio de 2025?",
        6 => "Que labora le fue asignada y en que lote?",
        7 => "Fueron asignadas otras personas a esta labor en el mismo sector?",
        8 => "Sabe usted cuantas personas fueron asignadas a esta labor en este",
        9 => "A qué hora inició a realizar la labor asignada?",
        10 => "Hasta que hora laboró?",
        11 => "Que cantidad de labor realizó?",
        12 => "A que hora abandonó el lugar de trabajo y se desplazó para la muleria?",
        13 => "Porque motivo no continúo realizando la labor asignada?",
        14 => "Tiene usted recomendaciones labores?",
        15 => "Se encontró usted con el supervisor en la muleria?",
        16 => "Se dirigió usted a la enfermería para reportar alguna molestía en su salud?",
        17 => "Sabe cuántas palmas podaron sus compañeros asignados a esta labor",
        18 => "Sabe si alguna otra persona abandonó la ejecución de la labor asignada?",                
        19 => "¿Desea agregar algo más a la presente diligencia o en ejercicio de su derecho a la defensa?"
    ];



    public function index(Request $request)
    {
        $query = $request->input('search');

        $faltas = FaltaDisciplinaria::where('estado', 1)
            // 🔹 SOLO desde febrero 2026 en adelante
            ->where('created_at', '>=', '2026-02-01 00:00:00')

            ->when($query, function ($q) use ($query) {
                $q->where(function ($subquery) use ($query) {
                    $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                        ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                        ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                        ->orWhere('fecha_falta', 'LIKE', "%$query%")
                        ->orWhere('clase_falta', 'LIKE', "%$query%")
                        ->orWhere('labor', 'LIKE', "%$query%");
                });
            })
            ->latest()
            ->paginate(5);

        if ($request->ajax()) {
            return view('faltas_disciplinarias.index', compact('faltas'))->render();
        }

        return view('faltas_disciplinarias.index', compact('faltas'));
    }


        public function enDescargos(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 2) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.gestionados', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.gestionados', compact('faltas'));
        }

        public function descargosPresentados(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 3) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.descargospresentados', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.descargospresentados', compact('faltas'));
        }

        public function gestionados(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 2) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.gestionados', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.gestionados', compact('faltas'));
        }

        public function pordesicion(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 3) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.decidir', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.decidir', compact('faltas'));
        }


        public function primeraDesicion(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 4) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.primeradesicion', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.primeradesicion', compact('faltas'));
        }

        public function yadecidido(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 6) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.terminado', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.terminado', compact('faltas'));
        }

        public function apelacion(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 5) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.apelacion ', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.apelacion', compact('faltas'));
        }

        public function descargos(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 2) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.descargos', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.descargos', compact('faltas'));
        }


         public function yaRevisados(Request $request)
        {
            $query = $request->input('search');

            $faltas = FaltaDisciplinaria::where('estado', 2) // Solo mostrar activas
                ->when($query, function ($q) use ($query) {
                    $q->where(function ($subquery) use ($query) {
                        $subquery->where('nombre_trabajador', 'LIKE', "%$query%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%$query%")
                                ->orWhere('fecha_reporte', 'LIKE', "%$query%")
                                ->orWhere('fecha_falta', 'LIKE', "%$query%")
                                ->orWhere('clase_falta', 'LIKE', "%$query%")
                                ->orWhere('labor', 'LIKE', "%$query%");
                    });
                })
                ->latest()
                ->paginate(5);

            if ($request->ajax()) {
                return view('faltas_disciplinarias.index', compact('faltas'))->render();
            }

            return view('faltas_disciplinarias.index', compact('faltas'));
        }

    

    public function create() {
        $clasesFalta = ClaseFalta::all();
        return view('faltas_disciplinarias.create', compact('clasesFalta'));
    }
    public function gestionarFase1($id)
    {
        $falta = FaltaDisciplinaria::findOrFail($id); // busca solo la falta que se seleccionó
        return view('faltas_disciplinarias.fase1', compact('falta'));
    }

public function store(Request $request)
{ 
  //  try {
        $request->validate([
            'numero_documento_trabajador' => 'required|exists:empleados,codigo',
            'pdf_evidencia' => 'nullable|mimes:pdf|max:2048',
            'firma_empleado' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $empleado = Empleado::where('codigo', $request->numero_documento_trabajador)->first();

        if (!$empleado) {
            return redirect()->route('empleados.create')
                ->with('error', 'El número de documento no está registrado.');
        }

        $data = $request->except(['firma_empleado']);

        /* =========================
           PDF EVIDENCIA
        ==========================*/
        if ($request->hasFile('pdf_evidencia')) {
            $pdf = $request->file('pdf_evidencia');
            $pdfName = time().'_'.$pdf->getClientOriginalName();
            $pdf->move(public_path('storage/pdfs_faltas'), $pdfName);
            $data['pdf_evidencia'] = 'storage/pdfs_faltas/'.$pdfName;
        }

        /* =========================
           FIRMA EMPLEADO
        ==========================*/
        if ($request->hasFile('firma_empleado')) {
            // Caso 1: Sube archivo
            $file = $request->file('firma_empleado');
            $filename = 'firma_emp_'.time().'.'.$file->getClientOriginalExtension();
            $path = 'storage/firmas/'.$filename;

            if (!file_exists(public_path('storage/firmas'))) {
                mkdir(public_path('storage/firmas'), 0755, true);
            }

            $file->move(public_path('storage/firmas'), $filename);
            $data['firma_empleado'] = $path;

        } elseif (!empty(auth()->user()->firma)) {
            // Caso 2: Toma la firma predeterminada del usuario
            $data['firma_empleado'] = auth()->user()->firma;

        } else {
            // Caso 3: Ni subió archivo ni tiene firma configurada
            return back()
                ->withInput()
                ->with('error', 'Debe existir una firma: suba una o registre su firma en su perfil.');
        }

        $data['usuario_id'] = auth()->id();

        // Guardar Falta
        $falta = FaltaDisciplinaria::create($data);

        // Enviar Correo
        Mail::to('nromero@bucarelia.com.co')->send(new FaltaDisciplinariaCreada($falta));

        // Registrar Movimiento
        MovimientoProceso::create([
            'proceso_id' => $falta->id,
            'codigo_proceso' => $falta->codigo ?? $falta->id, // Fallback si no existe atributo codigo
            'usuario_id' => auth()->id(),
            'accion' => 'Creación',
            'fecha_hora' => now(),
        ]);

        return redirect()
            ->route('faltas_disciplinarias.index')
            ->with('success', 'Falta disciplinaria registrada correctamente.');

   // } catch (\Exception $e) {
      //  Log::error("Error al guardar falta: ".$e->getMessage());
     ///   return back()->with('error', 'Error del sistema: '.$e->getMessage());
    //}
}

    

 
    public function show($id) {
        return view('faltas_disciplinarias.show', ['falta' => FaltaDisciplinaria::findOrFail($id)]);
    }


    



        public function update(Request $request, $id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);

        // Solo los campos que esperas actualizar
        $data = $request->only([
            'comentarios_gestion_humana',
            'compromiso',
            'descargo',
            'llamado_atencion',
            'sancion',
            'terminacion_contrato',
            'pdf_evidencia',
            'estado'
        ]);

        // Forzar el estado a 2
        
        // Manejar PDF si se sube
        

        $proceso->update($data);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo,
            'usuario_id' => Auth::id(),
            'accion' => 'Primera Decision',
            'fecha_hora' => \Carbon\Carbon::now(),
        ]);

        return redirect()->route('whatsapp.form')->with('success', 'Proceso actualizado correctamente.');
    }

        // app/Http/Controllers/FaltaDisciplinariaController.php

       public function fase1(Request $request, $id)
        {
            // 1. Validar todos los campos del formulario
            $validated = $request->validate([
                'comentarios_gestion_humana' => 'required|string|max:1000',
                'estado' => 'required',
                // La fecha y hora de citación solo es requerida si el estado es '2'
                'fecha_citacion' => 'required_if:estado,2|nullable|date',
                'hora_citacion' => 'required_if:estado,2|nullable|date_format:H:i',            ]);

            $falta = FaltaDisciplinaria::findOrFail($id);

            // 2. Asignar los valores del request al objeto $falta
            $falta->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
            $falta->estado = $validated['estado'];

            // 3. Asignar la fecha de citación solo si se seleccionó la opción correspondiente
            if ($validated['estado'] == '2' && isset($validated['fecha_citacion'])) {
                $falta->fecha_citacion = $validated['fecha_citacion'];
                $falta->hora_citacion = $validated['hora_citacion'];
            }

            // Guardar los cambios en la base de datos
            $falta->save();

            // Crear el movimiento del proceso
            $proceso = FaltaDisciplinaria::findOrFail($id);
            MovimientoProceso::create([
                'proceso_id' => $proceso->id,
                'codigo_proceso' => $proceso->codigo,
                'usuario_id' => Auth::id(),
                'accion' => 'Primera Decision',
                'fecha_hora' => \Carbon\Carbon::now(),
            ]);

            // ✅ CORRECCIÓN: Redirigir a una nueva ruta en lugar de retornar la vista directamente
            return redirect()->route('faltas_disciplinarias.aviso', ['id' => $falta->id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
        }

    public function Updatefase2(Request $request, $id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);

        $request->validate([
            'comentarios_descargos' => 'required|string|max:3000',
            'pdf_descargo' => 'nullable|file|mimes:pdf|max:20480' // max 20MB
        ]);

        // Actualizar los datos
        $proceso->comentarios_descargos = $request->comentarios_descargos;
        $proceso->estado = 3;

        // Subir el archivo PDF si se adjunta
        if ($request->hasFile('pdf_descargo')) {
            $pdf = $request->file('pdf_descargo');
            $pdfName = time() . '_' . $pdf->getClientOriginalName();
            $pdf->move(public_path('storage/pdfs_faltas'), $pdfName);
            $proceso->pdf_descargo = 'storage/pdfs_faltas/' . $pdfName; // Ruta pública
        }

        $proceso->save();

        // Guardar movimiento
        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo,
            'usuario_id' => Auth::id(),
            'accion' => 'Descargos Presentados (Fase 2)',
            'fecha_hora' => now(),
        ]);

        return redirect()->route('faltas_disciplinarias.formulario_descargos', [
        'id' => $proceso->id,
        'numero_documento_trabajador' => $proceso->numero_documento_trabajador,
        'nombre_trabajador' => $proceso->nombre_trabajador,
        'fecha_actual' => now()->format('d-m-Y'),
        'hora_actual' => now()->format('h:i A')
    ]);
    }


    

    public function updateFin(Request $request)
    {
            $id = $request->faltas_disciplinaria; // O $request->input('id')

        $proceso = FaltaDisciplinaria::findOrFail($id);

        // Solo los campos que esperas actualizar
        
        $data = $request->only([
            'comentarios_gestion_humana',
            'compromiso',
            'descargo',
            'llamado_atencion',
            'sancion',
            'terminacion_contrato',
            'pdf_evidencia'
        ]);
         $proceso->estado = 4;

        // Forzar el estado a 2
        
        // Manejar PDF si se sube
        

        $proceso->update($data);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo,
            'usuario_id' => Auth::id(),
            'accion' => 'Primera Decision',
            'fecha_hora' => \Carbon\Carbon::now(),
        ]);
         return redirect()->route('faltas_disciplinarias.aviso', ['id' => $id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
    }




    public function apelar(Request $request)
        {
            $id = $request->faltas_disciplinaria; // O $request->input('id')

            $proceso = FaltaDisciplinaria::findOrFail($id);

            // Solo los campos que esperas actualizar
            
            $data = $request->only([
                'apelo',
                'comentario_apelacion',
                
            ]);
            $proceso->estado = 5;

            $proceso->update($data);

            MovimientoProceso::create([
                'proceso_id' => $proceso->id,
                'codigo_proceso' => $proceso->codigo,
                'usuario_id' => Auth::id(),
                'accion' => 'movimiento apelacion',
                'fecha_hora' => \Carbon\Carbon::now(),
            ]);
            return redirect()->route('faltas_disciplinarias.aviso', ['id' => $id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
        }
        
        public function respuestaapelar(Request $request)
        {
            $id = $request->faltas_disciplinaria; // O $request->input('id')

            $proceso = FaltaDisciplinaria::findOrFail($id);

            // Solo los campos que esperas actualizar
            
            $data = $request->only([
                'respondio_apelacion',
                'respuesta_apelacion',
                
            ]);
            $proceso->estado = 6;

            $proceso->update($data);

            MovimientoProceso::create([
                'proceso_id' => $proceso->id,
                'codigo_proceso' => $proceso->codigo,
                'usuario_id' => Auth::id(),
                'accion' => 'movimiento apelacion',
                'fecha_hora' => \Carbon\Carbon::now(),
            ]);
            return redirect()->route('faltas_disciplinarias.aviso', ['id' => $id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
        }


    public function destroy($id)
        {
            // Obtener la falta
            $falta = FaltaDisciplinaria::findOrFail($id);

            // Guardar en el historial de movimientos
            MovimientoProceso::create([
                'proceso_id' => $falta->id,
                'usuario_id' => Auth::id(),
                'codigo_proceso' => $falta->codigo,
                'accion' => 'Desactivación',
                'fecha_hora' => Carbon::now()
            ]);

            // Desactivar la falta en lugar de eliminar
            $falta->estado = 0;
            $falta->save();

            return redirect()->route('faltas_disciplinarias.index')
                            ->with('success', 'Falta disciplinaria desactivada correctamente.');
        }



    public function buscar()
    {
        return view('faltas_disciplinarias.buscar'); // Vista del formulario de búsqueda
    }

    public function buscarproceso(Request $request)
    {   
        $request->validate([
            'documento' => 'required|numeric'
        ]);

        $documento = $request->input('documento');
        $procesos = FaltaDisciplinaria::where('numero_documento_trabajador', $documento)
                    ->where('estado', '!=', 0)
                    ->get();


        return view('faltas_disciplinarias.listado', compact('procesos', 'documento'));
    }

    public function detalle($id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.detalle', compact('proceso'));
    }
    public function Fase2($id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.fase2', compact('proceso'));
    }
     public function Fase0($id)
    {
        $falta = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.fase1', compact('falta'));
    }
     // En tu controlador FaltaDisciplinariaController

// En tu controlador FaltaDisciplinariaController

public function Tomardesicion($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.tomardesicion', compact('proceso'));
}

public function Desicionuno($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.primera_desicion', compact('proceso'));
}

public function enapelacion($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.enapelacion', compact('proceso'));
}

public function desicionfinal($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.desicionfinal', compact('proceso'));
}

public function generarPDF($id)
{
    $proceso = FaltaDisciplinaria::findOrFail($id);

    // Generar PDF principal con DomPDF
    $dompdf = Pdf::loadView(
        'faltas_disciplinarias.pdf_falta',
        compact('proceso')
    )->setPaper('letter', 'portrait');

    $mainPdfContent = $dompdf->output();

    // Crear archivo temporal
    $tempPdf = storage_path(
        'app/temp_falta_' . $proceso->id . '_' . time() . '.pdf'
    );

    file_put_contents($tempPdf, $mainPdfContent);

    $finalPdf = new \setasign\Fpdi\Fpdi();

    // ==========================
    // PDF PRINCIPAL
    // ==========================
    $mainPages = $finalPdf->setSourceFile($tempPdf);

    for ($i = 1; $i <= $mainPages; $i++) {

        $template = $finalPdf->importPage($i);

        $size = $finalPdf->getTemplateSize($template);

        $finalPdf->AddPage(
            $size['orientation'],
            [$size['width'], $size['height']]
        );

        $finalPdf->useTemplate($template);
    }

    // ==========================
    // PDF EVIDENCIA (OPCIONAL)
    // ==========================
    if (
        !empty($proceso->pdf_evidencia) &&
        file_exists(public_path($proceso->pdf_evidencia))
    ) {

        try {

            $evidenciaPath = public_path($proceso->pdf_evidencia);

            $evidenciaPages = $finalPdf->setSourceFile($evidenciaPath);

            for ($i = 1; $i <= $evidenciaPages; $i++) {

                $template = $finalPdf->importPage($i);

                $size = $finalPdf->getTemplateSize($template);

                $finalPdf->AddPage(
                    $size['orientation'],
                    [$size['width'], $size['height']]
                );

                $finalPdf->useTemplate($template);
            }

        } catch (\Throwable $e) {

            Log::error('Error al anexar PDF de evidencia', [
                'proceso_id' => $proceso->id,
                'archivo' => $proceso->pdf_evidencia,
                'error' => $e->getMessage()
            ]);

            // Continúa sin anexar la evidencia
        }
    }

    // Generar PDF final
    $pdfOutput = $finalPdf->Output('S');

    // Eliminar temporal
    if (file_exists($tempPdf)) {
        unlink($tempPdf);
    }

    return response($pdfOutput)
        ->header('Content-Type', 'application/pdf')
        ->header(
            'Content-Disposition',
            'inline; filename="Falta_' . $proceso->codigo . '.pdf"'
        );
}

        // envio de noticiaciones por whatsapp 

        public function showForm()
            {
                return view('faltas_disciplinarias.aviso');
            }

            public function sendMessage(Request $request)
            {
                $request->validate([
                    'phone' => 'required|string|min:10',
                    'message' => 'required|string'
                ]);

                $phone = $this->cleanPhoneNumber($request->phone);
                $message = urlencode($request->message);
                
                $whatsappUrl = "https://wa.me/{$phone}?text={$message}";

                return redirect()->away($whatsappUrl);
            }

            private function cleanPhoneNumber($phone)
            {
                // Elimina todo excepto números
                $cleaned = preg_replace('/[^0-9]/', '', $phone);
                
                // Si no tiene código de país, asumimos Venezuela (+58)
                if (strlen($cleaned) === 10 && substr($cleaned, 0, 1) === '4') {
                    $cleaned = '58' . $cleaned;
                }
                
                return $cleaned;
            }

    public function sendEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'message' => 'required|string|max:3000',
            'subject' => 'sometimes|string|max:100'
        ]);

        try {
            Mail::to($validated['email'])
                ->send(new CustomEmail([
                    'email' => $validated['email'],
                    'message' => $validated['message'],
                    'subject' => $validated['subject'] ?? 'Mensaje de ' . config('app.name')
                ]));
        return redirect()->route('faltas_disciplinarias.index') // Cambia esto
               ->with('success', 'Correo de Aviso enviado exitosamente al Correo del Empleado!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error al enviar: ' . $e->getMessage());
        }
    }

public function mostrarFormularioDescargos($id)
{
    $proceso = FaltaDisciplinaria::with([
        'cuestionarios.preguntas.respuestas' => function ($query) use ($id) {
            $query->where('falta_disciplinaria_id', $id);
        }
    ])->findOrFail($id);

    return view('faltas_disciplinarias.formulario_descargos', [
        'proceso' => $proceso,
        'fecha_actual' => request('fecha_actual', now()->format('d-m-Y')),
        'hora_actual' => request('hora_actual', now()->format('h:i A'))
    ]);
}


    

    public function guardarDescargos(Request $request, $id)
{
    // 1. Reglas de validación
    $reglasValidacion = [
        'direccion' => 'required|string|max:255',
        'labor' => 'required|string|max:255',
        'comentarios' => 'required|string|max:5000',
        'telefono' => 'required|string|max:20',
        'firma_implicado' => 'required|string|max:255',

        // ❌ Ya no obligatorio si usas múltiples testigos
        // 'firma_responsable' => 'required|string|max:255',

        'respuestas' => 'required|array',
        'respuestas.*' => 'required|string|max:1000',

        // ✅ NUEVO
        'testigos' => 'nullable|array',
        'testigos.*.nombre' => 'nullable|string|max:255',
        'testigos.*.cargo' => 'nullable|string|max:255',
    ];

    // 2. Validar
    $datosValidados = $request->validate($reglasValidacion);

    /*
    |--------------------------------------------------------------------------
    | LIMPIAR TESTIGOS VACÍOS (IMPORTANTE)
    |--------------------------------------------------------------------------
    */
    $testigos = collect($request->testigos ?? [])
        ->filter(function ($t) {
            return !empty($t['nombre']) || !empty($t['cargo']);
        })
        ->values()
        ->toArray();

    // 3. Preparar datos
    $datosDescargo = [
        'direccion_trabajador' => $datosValidados['direccion'],
        'labor' => $datosValidados['labor'],
        'comentarios' => $datosValidados['comentarios'],
        'telefono_trabajador' => $datosValidados['telefono'],
        'firma_implicado' => $datosValidados['firma_implicado'],
        'respuestas' => $datosValidados['respuestas'],

        // ✅ NUEVO
        'testigos' => $testigos
    ];

    try {
        DB::beginTransaction();

        // 4. Guardar
        $descargo = Descargo::updateOrCreate(
            ['falta_disciplinaria_id' => $id],
            $datosDescargo
        );

        // 5. Estado
        FaltaDisciplinaria::where('id', $id)->update(['estado' => 3]);

        // 6. Movimiento
        $proceso = FaltaDisciplinaria::find($id);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo,
            'usuario_id' => Auth::id(),
            'accion' => 'Descargos registrados',
            'fecha_hora' => now(),
            'comentarios' => 'Se completó el formulario de descargos'
        ]);

        DB::commit();

        return $this->generarPdfDescargosConDatos($id, $descargo);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error al guardar descargos: ' . $e->getMessage());

        return back()
            ->withInput()
            ->with('error', 'Ocurrió un error al guardar los descargos.');
    }
}


    public function generarPdfDescargosConDatos($id, $descargo)
        {
            $proceso = FaltaDisciplinaria::with([
                'cuestionarios.preguntas' => function ($q) {
                    $q->with('respuestas');
                }
            ])->findOrFail($id);

            $pdf = PDF::loadView('faltas_disciplinarias.pdf_descargos', [
                'proceso' => $proceso,
                'descargo' => $descargo,
                'fecha_actual' => now()->format('d-m-Y'),
                'hora_actual' => now()->format('h:i A')
            ])->setPaper('letter', 'portrait');

            return $pdf->download('acta-descargos-' . $proceso->codigo . '.pdf');
        }



      // En tu FaltaDisciplinariaController, agrega este nuevo método
        public function showAviso($id)
        {
            $falta = FaltaDisciplinaria::findOrFail($id);
            $empleado = Empleado::where('codigo', $falta->numero_documento_trabajador)->first();

            return view('faltas_disciplinarias.aviso', [
                'numero_documento' => $falta->numero_documento_trabajador,
                'email' => $empleado->correo ?? null,
                'falta' => $falta,
                'empleado' => $empleado
            ]);
        }

        // En tu controlador FaltaDisciplinariaController
        public function verDescargos($id)
            {
                $falta = FaltaDisciplinaria::with(['descargoDetalles', 'cuestionarios.preguntas'])->findOrFail($id);

                if ($falta->descargoDetalles) {
                    $descargo = $falta->descargoDetalles;
                    
                    // Obtener todas las preguntas con sus textos
                    $preguntasConTexto = [];
                    
                    foreach ($falta->cuestionarios as $cuestionario) {
                        foreach ($cuestionario->preguntas as $pregunta) {
                            $preguntasConTexto[$pregunta->id] = $pregunta->pregunta;
                        }
                    }

                    return view('faltas_disciplinarias.ver_descargos', compact('descargo', 'preguntasConTexto', 'falta'));
                }

                return back()->with('error', 'No se encontraron descargos para este proceso.');
            }


// ++++++++++++ GENERACION DE REPORTE *************************************//

   public function reporte(Request $request)
{
    $query = \App\Models\FaltaDisciplinaria::query();

    // Filtro por fecha usando 'fecha_reporte' que existe en tu modelo
    if($request->fecha_inicio && $request->fecha_fin){
        $query->whereBetween(
            'fecha_falta', 
            [$request->fecha_inicio, $request->fecha_fin]
        );
    }

    if($request->estado){
        $query->where('estado', $request->estado);
    }

    // Ordenamos por la fecha de reporte más reciente
    $registros = $query->orderByDesc('fecha_falta')->paginate(10);

    return view(
        'faltas_disciplinarias.reporte', // Cambiado de revision_desempeno a tu carpeta actual
        compact('registros')
    );
}

       public function generarPdfSeleccion(Request $request)
{
    $ids = $request->ids;

    if(!$ids){
        return back()->with('error', 'No seleccionaste registros');
    }

    $registros = \App\Models\FaltaDisciplinaria::whereIn('id', $ids)->get();

    // Asegúrate de crear esta vista en resources/views/faltas_disciplinarias/pdf_multiple.blade.php
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
        'faltas_disciplinarias.pdf_multiple', 
        compact('registros')
    );

    return $pdf->stream('reporte_faltas_disciplinarias.pdf');
}


} 