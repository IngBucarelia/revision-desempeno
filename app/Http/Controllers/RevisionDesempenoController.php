<?php

namespace App\Http\Controllers;

use App\Mail\RevisionesPendientesMail;
use App\Models\RevisionDesempeno;
use App\Models\FaltaDisciplinaria;
use App\Models\LlamadoAtencion;

use Illuminate\Http\Request;
use App\Models\Empleado;
use App\Models\MovimientoLlamado;
use App\Models\MovimientoRevision;
use App\Models\Suspension;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class RevisionDesempenoController extends Controller
{
    
    
   public function index(Request $request)
{
    $query = $request->input('search');
    $estado = $request->input('estado'); // 👈 nuevo

    $registros = \App\Models\RevisionDesempeno::with('elaborado')
        ->where('status', '!=', 0)
        
        ->when($estado, function ($q) use ($estado) {
            $q->where('estado', $estado); // 👈 filtra por estado
        })

        ->when($query, function ($q) use ($query) {
            $q->where(function ($sub) use ($query) {
                $sub->where('cedula', 'LIKE', "%{$query}%")
                    ->orWhere('nombre_trabajador', 'LIKE', "%{$query}%")
                    ->orWhere('fecha_solicitud', 'LIKE', "%{$query}%")
                    ->orWhere('estado', 'LIKE', "%{$query}%");
            });
        })
        ->orderByDesc('fecha_solicitud')
        ->paginate(7);

    if ($request->ajax()) {
        return view('revision_desempeno.index', compact('registros'))->render();
    }

    return view('revision_desempeno.index', compact('registros'));
}

    public function create()
    {
        $empleados = Empleado::all();

        // Obtener únicamente empleados cuyo role_id = 2
        $empleadosGestionHumana = User::where('role_id', 2)->get();
        $jefe = User::whereIn('role_id', [4,5,7,10,11,13,2,1])->get();


        return view('revision_desempeno.create', [
            'empleados' => $empleados,
            'empleadosGestionHumana' => $empleadosGestionHumana,
            'jefe' => $jefe
        ]);
    }


    public function store(Request $request)
    {
        $revision = RevisionDesempeno::create($request->all());
        $ultimoRegistro = RevisionDesempeno::latest('id')->first();

        MovimientoRevision::create([
            'llamado_id' => $ultimoRegistro->id,
            'codigo_llamado' => $ultimoRegistro->id, 
            'usuario_id' => Auth::id(),
            'accion' => 'Creación',
            'fecha_hora' => Carbon::now(),
        ]);
        //return redirect()->route('revision_desempeno.edit.gh', $revision->id);
        return redirect()->route('revision_desempeno.lista.gh');

    }

    public function update(Request $request, $id)
{
    $registro = RevisionDesempeno::findOrFail($id);

    $data = $request->except([
        '_token',
        '_method',
        'gh_firma',
        'sst_firma',
        'jefe_firma',
        'gh_firma_actual',
        'sst_firma_actual',
        'jefe_firma_actual',
    ]);

    // Cargar datos al modelo
    $registro->fill($data);

    /*
    |--------------------------------------------------------------------------
    | MANEJO DE FIRMAS
    |--------------------------------------------------------------------------
    */

    foreach (['gh','sst','jefe'] as $rol) {

        $campo = $rol.'_firma';
        $actual = $rol.'_firma_actual';

        if ($request->hasFile($campo)) {

            $nombre = uniqid().'_'.$campo.'.'.$request->$campo->extension();

            $request->$campo->move(public_path('storage/firmas'), $nombre);

            $registro->$campo = 'storage/firmas/'.$nombre;

        } elseif ($request->filled($actual)) {

            $registro->$campo = $request->$actual;

        }

    }

    $registro->save();

    return back()->with('success', 'Registro actualizado correctamente');
}

    public function destroy($id)
{
    $registro = RevisionDesempeno::findOrFail($id);

    // Cambiar estado a inactivo (eliminación lógica)
    $registro->status = 0;
    $registro->save();

    // Registrar movimiento DEL MISMO REGISTRO
    MovimientoRevision::create([
        'llamado_id'     => $registro->id,
        'codigo_llamado' => $registro->codigo ?? $registro->id,
        'usuario_id'     => Auth::id(),
        'accion'         => 'Eliminación',
        'fecha_hora'     => Carbon::now(),
    ]);

    return redirect()
        ->route('revision_desempeno.index')
        ->with('success', 'Registro eliminado correctamente.');
}
    // *****************************   listados de revision por estados *******************************************

    public function listaGh(Request $request)
{
    $user = Auth::user();
    
    // Iniciamos la consulta
    $query = RevisionDesempeno::query(); 

    // AGREGAMOS LA CONDICIÓN: Solo las que no tienen firma de GH
    $query->whereNull('gh_firma');

    // Filtro de seguridad por usuario (opcional, según tu necesidad)
    if ($user->role_id !== 1) {
        $query->where('asignado_gh', $user->id);
    }

    // Buscador para filtrar entre todos los resultados nulos
    if ($request->filled('search')) {
        $buscar = $request->input('search');
        $query->where(function ($q) use ($buscar) {
            $q->where('id', 'like', "%$buscar%")
                ->orWhere('cedula', 'like', "%$buscar%")
                ->orWhere('nombre_trabajador', 'like', "%$buscar%");
        });
    }

    $revisiones = $query->latest('fecha_solicitud')->paginate(10);

    if ($request->ajax()) {
        return view('revision_desempeno.panel_gh', compact('revisiones'))->render();
    }

    return view('revision_desempeno.panel_gh', compact('revisiones'));
}


    public function listaSst(Request $request)
        {
        $user = Auth::user();

        $query = RevisionDesempeno::whereNull('sst_firma') // Condición fija obligatoria
        ->where(function ($q) {
            // Grupo de condiciones opcionales (OR)
            $q->whereIn('estado', ['sst', 'jefe', 'diligenciado_gh'])
            ->orWhereNull('sst_diligenciado_por')
            ->orWhere('sst_diligenciado_por', '');
        });
            //$query = RevisionDesempeno::query();

            // Si NO es administrador, filtra por el usuario asignado
            if ($user->role_id !== 1) {
                $query->where('asignado_sst', $user->id);
            }

            // Filtros si deseas
             if ($request->filled('search')) {
                $buscar = $request->input('search');
                $query->where(function ($q) use ($buscar) {
                    $q->where('id', 'like', "%$buscar%")
                    ->orWhere('cedula', 'like', "%$buscar%")
                    ->orWhere('fecha_solicitud', 'like', "%$buscar%")
                    ->orWhere('nombre_trabajador', 'like', "%$buscar%");
                });
            }
             $revisiones = $query->latest('fecha_solicitud')->paginate(7);

            if ($request->ajax()) {
                return view('revision_desempeno.panel_sst', compact('revisiones'))->render();
            }

            return view('revision_desempeno.panel_sst', compact('revisiones'));
        }



    public function listaJefe(Request $request)
{
    $user = Auth::user();

    $query = RevisionDesempeno::query();

    // filtro principal

    // filtro por jefe si no es admin
    if ($user->role_id != 1) {
       $query->where('jefe', $user->id)
      ->where('created_at', '>=', now()->subDays(365))
      ->whereIn('reviso_director_agronomico', [0, 1]);
    }

    // buscador
    if ($request->filled('search')) {

        $buscar = $request->search;

        $query->where(function ($q) use ($buscar) {

            $q->where('id', 'like', "%{$buscar}%")
            ->orWhere('cedula', 'like', "%{$buscar}%")
            ->orWhere('fecha_solicitud', 'like', "%{$buscar}%")
            ->orWhere('nombre_trabajador', 'like', "%{$buscar}%");

        });
    }

    $revisiones = $query
        ->orderBy('fecha_solicitud', 'desc')
        ->paginate(7);

    if ($request->ajax()) {
        return view('revision_desempeno.panel_jefe', compact('revisiones'))->render();
    }

    return view('revision_desempeno.panel_jefe', compact('revisiones'));
}


    public function listaGerencia(Request $request)
    {
        $user = Auth::user();

        // 1. Iniciamos la consulta con los filtros de estado O la marca especial de gerencia
        $query = RevisionDesempeno::where(function ($q) {
            $q->whereIn('estado', ['gerencia', 'diligenciado_sst', 'sst'])
              ->orWhere('gerencia_cumple', 3);
        });

        // 2. Aplicamos la condición fija: Solo lo que no tenga fecha de gerencia
        // Esto hará que tu lista sea de "Pendientes"
        $query->whereNull('fecha_gerencia');

        // 3. Filtro de búsqueda (si el usuario escribe en el input)
        if ($request->filled('search')) {
            $buscar = $request->input('search');
            $query->where(function ($q) use ($buscar) {
                $q->where('id', 'like', "%$buscar%")
                  ->orWhere('cedula', 'like', "%$buscar%")
                  ->orWhere('nombre_trabajador', 'like', "%$buscar%")
                  ->orWhere('fecha_solicitud', 'like', "%$buscar%");
            });
        }

        // 4. Ordenar por lo más reciente y paginar
        $revisiones = $query->latest('fecha_solicitud')->paginate(7);

        // 5. Manejo de respuesta AJAX (para que la búsqueda sea fluida sin recargar)
        if ($request->ajax()) {
            return view('revision_desempeno.panel_gerencia', compact('revisiones'))->render();
        }

        // 6. Retorno de vista normal
        return view('revision_desempeno.panel_gerencia', compact('revisiones'));
    }



    public function terminados(Request $request)
    {
        $userId = Auth::id();

        $query = RevisionDesempeno::where('gerencia_cumple', 'si');

          

        // Filtros si deseas
         if ($request->filled('search')) {
                $buscar = $request->input('search');
                $query->where(function ($q) use ($buscar) {
                    $q->where('id', 'like', "%$buscar%")
                    ->orWhere('cedula', 'like', "%$buscar%")
                    ->orWhere('fecha_solicitud', 'like', "%$buscar%")
                    ->orWhere('nombre_trabajador', 'like', "%$buscar%");
                });
            }
             $revisiones = $query->latest('fecha_solicitud')->paginate(7);

            if ($request->ajax()) {
                return view('revision_desempeno.panel_terminado', compact('revisiones'))->render();
            }

            return view('revision_desempeno.panel_terminado', compact('revisiones'));
        }

    public function terminadosNo(Request $request)
    {
        $userId = Auth::id();

        $query = RevisionDesempeno::where('estado', 'terminado')
         ->where('gerencia_cumple', 'no');

          

       // Filtros si deseas
         if ($request->filled('search')) {
                $buscar = $request->input('search');
                $query->where(function ($q) use ($buscar) {
                    $q->where('id', 'like', "%$buscar%")
                    ->orWhere('cedula', 'like', "%$buscar%")
                    ->orWhere('fecha_solicitud', 'like', "%$buscar%")
                    ->orWhere('nombre_trabajador', 'like', "%$buscar%");
                });
            }
             $revisiones = $query->latest('fecha_solicitud')->paginate(7);

            if ($request->ajax()) {
                return view('revision_desempeno.panel_terminado_no', compact('revisiones'))->render();
            }

            return view('revision_desempeno.panel_terminado_no', compact('revisiones'));
        }


// ***************************************** Zona de ediciones por estado *************************************
public function detalleRevision($id)
    {
        $registro = RevisionDesempeno::findOrFail($id);
        $empleadosGestionHumana = Empleado::where('rol', 'sst')->get();
        $jefe_inmediato = Empleado::where('rol', 'jefe_inmediato')->get();
        return view('revision_desempeno.detalle', compact('registro', 'empleadosGestionHumana', 'jefe_inmediato'));
    }    

public function editGH($id)
{
    $revision = RevisionDesempeno::findOrFail($id);
    $empleadosGestionHumana = User::whereIn('role_id', [11, 13])->get();
    $usuario = auth()->user();

    // BUSCAR REGISTRO DE GESTACIÓN ACTIVO
    // Buscamos por la cédula del trabajador y que el caso no haya finalizado (ej. que no sea 'NACIO' o que esté activo)
    $esposaEmbarazada = \App\Models\EstadoGestacion::where('cedula', $revision->cedula)
                        ->where('activo', true)
                        ->where('caso', '!=', 'NACIO') 
                        ->first();

    return view('revision_desempeno.edit_gh', compact(
        'revision',
        'empleadosGestionHumana',
        'usuario',
        'esposaEmbarazada' // Pasamos la variable a la vista
    ));
}


   
   public function updateGH(Request $request, $id)
{
    Log::info('===== INICIO updateGH =====');
    Log::info('ID recibido:', ['id' => $id]);
    Log::info('Request recibido:', $request->all());

    $revision = RevisionDesempeno::findOrFail($id);
    $usuario  = auth()->user();

    Log::info('Registro encontrado (Pre-update):', $revision->toArray());

    try {

        $validatedData = $request->validate([
            'faltas_disciplinarias' => 'nullable|integer',
            'llamados_atencion'     => 'nullable|integer',
            'sanciones'             => 'nullable|integer',
            'inasistencias'         => 'nullable|integer',
            'suspenciones'          => 'nullable|integer',
            'gh_cumple'             => 'nullable|in:0,1',
            'observaciones_gh'      => 'nullable|string|max:1000',
            'gh_diligenciado_por'   => 'required|string|max:255',
            'gh_firma'              => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'gh_firma_actual'       => 'nullable|string',
            'gh_fecha'              => 'required|date',
            'estado'                => 'nullable|string',      
        ]);

        Log::info('Validación OK');

        // ================= FIRMA =================
        $firmaPath = $revision->gh_firma;

        // CASO 1: EL USUARIO SUBE UNA FIRMA
        if ($request->hasFile('gh_firma')) {

            Log::info('Nueva firma subida');

            // eliminar firma anterior de la revisión
            if ($revision->gh_firma && file_exists(public_path($revision->gh_firma))) {
                unlink(public_path($revision->gh_firma));
            }

            // eliminar firma anterior del usuario (si existía)
            if ($usuario->firma && file_exists(public_path($usuario->firma))) {
                unlink(public_path($usuario->firma));
            }

            $file = $request->file('gh_firma');
            $filename = time() . '_' . $file->getClientOriginalName();
            $firmaPath = 'storage/firmas/' . $filename;

            if (!file_exists(public_path('storage/firmas'))) {
                mkdir(public_path('storage/firmas'), 0755, true);
            }

            $file->move(public_path('storage/firmas'), $filename);

            // GUARDAR EN USUARIO
            $usuario->firma = $firmaPath;
            $usuario->save();

            Log::info('Firma guardada en usuario y revisión', ['firma' => $firmaPath]);
        }

        // CASO 2: NO SUBIÓ FIRMA PERO EL USUARIO YA TIENE
        elseif (!$revision->gh_firma && $usuario->firma) {

            Log::info('Usando firma existente del usuario');
            $firmaPath = $usuario->firma;
        }

        // CASO 3: MANTENER FIRMA ACTUAL DE LA REVISIÓN
        elseif ($request->has('gh_firma_actual')) {

            Log::info('Manteniendo firma actual de la revisión');
            $firmaPath = $request->gh_firma_actual;
        }

        // CASO 4: NO HAY FIRMA
        else {
            $firmaPath = null;
        }

        $validatedData['gh_firma'] = $firmaPath;

        // ================= ACTUALIZAR REVISIÓN =================
        $revision->update($validatedData);

        Log::info('Revisión actualizada correctamente');

        MovimientoRevision::create([
            'llamado_id'    => $revision->id,
            'codigo_llamado'=> $revision->id,
            'usuario_id'    => auth()->id(),
            'accion'        => 'Editó GH',
            'fecha_hora'    => Carbon::now(),
        ]);

        return redirect()
            ->route('revision_desempeno.lista.gh')
            ->with('success', 'Revisión actualizada correctamente');

    } catch (\Throwable $e) {

        Log::error('ERROR updateGH', [
            'mensaje' => $e->getMessage(),
            'linea'   => $e->getLine(),
            'archivo' => $e->getFile(),
        ]);

        return back()
            ->withInput()
            ->with('error', 'Error al guardar la revisión');
    }
}

    public function editSST($id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $empleados = User::whereIn('role_id', [10, 11, 12, 4, 5,13])->get();
        return view('revision_desempeno.editSST', compact('revision', 'empleados'));
    }
    public function updateSST(Request $request, $id)
{
    $revision = RevisionDesempeno::findOrFail($id);

    $validatedData = $request->validate([
        'cumplimiento_sgsst' => 'nullable|string',
        'habitos_comportamientos' => 'nullable|string',
        'sst_diligenciado_por' => 'required|string',

        // FIRMA
        'sst_firma' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'sst_firma_actual' => 'nullable|string',

        'sst_fecha' => 'required|date',
        'sst_cumple' => 'nullable|string',
        'asignado_gerencia' => 'nullable|string',
        'estado' => 'required|string',
        'mensaje_gerencia' => 'nullable|string',
    ]);

    try {

        /* ============================
           MANEJO CORRECTO FIRMA SST
           ============================ */

        if ($request->hasFile('sst_firma')) {

            if ($revision->sst_firma && file_exists(public_path($revision->sst_firma))) {
                unlink(public_path($revision->sst_firma));
            }

            $file = $request->file('sst_firma');
            $filename = time() . '_' . $file->getClientOriginalName();

            $dir = public_path('storage/firmas');
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $filename);

            $validatedData['sst_firma'] = 'storage/firmas/' . $filename;

        } elseif ($revision->sst_firma) {

            // Mantener firma existente
            $validatedData['sst_firma'] = $revision->sst_firma;

        } elseif (auth()->user()->firma) {

            // Copiar firma del usuario
            $validatedData['sst_firma'] = auth()->user()->firma;

        } else {

            $validatedData['sst_firma'] = null;
        }

        /* ============================ */

        $revision->update($validatedData);

        $ultimoRegistro = RevisionDesempeno::latest('updated_at')->first();

        MovimientoRevision::create([
            'llamado_id' => $ultimoRegistro->id,
            'codigo_llamado' => $ultimoRegistro->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Edito SST',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('revision_desempeno.lista.sst', $revision->id)
            ->with('success', 'Sección SST actualizada correctamente');

    } catch (\Exception $e) {

        Log::error('Error al actualizar SST: ' . $e->getMessage());

        return back()
            ->with('error', 'Error al guardar: ' . $e->getMessage())
            ->withInput();
    }
}


    
    public function editJefe($id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $empleados = User::whereIn('role_id', [13,3])->get();
        $jefe_inmediato = Empleado::where('rol', 'jefe_inmediato')->get();
        return view('revision_desempeno.editjefe', compact('revision', 'empleados', 'jefe_inmediato'));
    }

    public function updateJefe(Request $request, $id)
    {
        $revision = RevisionDesempeno::findOrFail($id);

        $validatedData = $request->validate([
            'labor_actual' => 'nullable|string',
            'labores_desempenadas' => 'nullable|string',
            'calidad_labor' => 'nullable|string',
            'cumplimiento' => 'nullable|string',
            'productividad' => 'nullable|string',
            'relaciones' => 'nullable|string',
            'otras' => 'nullable|string',
            'jefe_inmediato' => 'nullable|string',
            'jefe_diligenciado_por' => 'required|string',

            // FIRMA
            'jefe_firma' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'jefe_firma_actual' => 'nullable|string',

            'jefe_fecha' => 'required|date',
            'jefe_cumple' => 'nullable|string',
            'asignado_sst' => 'nullable|string',
            'estado' => 'required|string',
            'revisado_por' => 'nullable|string',
            'reviso_director_agronomico' => 'nullable|integer'
        ]);

        try {

            /* ============================
            MANEJO CORRECTO DE LA FIRMA
            ============================ */

            if ($request->hasFile('jefe_firma')) {

                // Eliminar firma anterior SOLO si existe
                if ($revision->jefe_firma && file_exists(public_path($revision->jefe_firma))) {
                    unlink(public_path($revision->jefe_firma));
                }

                $file = $request->file('jefe_firma');
                $filename = time() . '_' . $file->getClientOriginalName();

                $dir = public_path('storage/firmas');
                if (!file_exists($dir)) {
                    mkdir($dir, 0755, true);
                }

                $file->move($dir, $filename);

                $validatedData['jefe_firma'] = 'storage/firmas/' . $filename;

            } elseif ($revision->jefe_firma) {

                // Mantener firma ya guardada
                $validatedData['jefe_firma'] = $revision->jefe_firma;

            } elseif (auth()->user()->firma) {

                // COPIAR firma del usuario si no hay firma en la revisión
                $validatedData['jefe_firma'] = auth()->user()->firma;

            } else {

                $validatedData['jefe_firma'] = null;
            }

            /* ============================ */

            $revision->update($validatedData);

            $ultimoRegistro = RevisionDesempeno::latest('updated_at')->first();

            MovimientoRevision::create([
                'llamado_id' => $ultimoRegistro->id,
                'codigo_llamado' => $ultimoRegistro->id,
                'usuario_id' => Auth::id(),
                'accion' => 'Edito Jefe',
                'fecha_hora' => Carbon::now(),
            ]);

            return redirect()
                ->route('revision_desempeno.lista.jefe', $revision->id)
                ->with('success', 'Evaluación de Jefatura actualizada correctamente');

        } catch (\Exception $e) {

            Log::error('Error al actualizar evaluación de jefatura: ' . $e->getMessage());

            return back()
                ->with('error', 'Error al guardar: ' . $e->getMessage())
                ->withInput();
        }
    }


    public function editGerencia($id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $empleados = Empleado::all();
        return view('revision_desempeno.editGerencia', compact('revision', 'empleados'));
    }

    public function detalle($id)
    {
        $registro = RevisionDesempeno::findOrFail($id);
        $empleados = Empleado::all();
        $registro->elaborado_nombre = optional(\App\Models\Empleado::find($registro->elaborado_por))->nombre;
        $registro->revisado_nombre = optional(\App\Models\Empleado::find($registro->revisado_por))->nombre;
        $registro->aprobado_nombre = optional(\App\Models\Empleado::find($registro->aprobado_por))->nombre;

        return view('revision_desempeno.detalle', compact('registro', 'empleados'));
    }

    public function updateGerencia(Request $request, $id)
{
    $revision = RevisionDesempeno::findOrFail($id);

    $validatedData = $request->validate([
        'fecha_gerencia' => 'required|date',
        'gerencia_cumple' => 'nullable|string',
        'observaciones_gerencia' => 'nullable|string',
        'autorizado_por' => 'required|string',

        // FIRMA
        'firma_autorizado' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'firma_autorizado_actual' => 'nullable|string',

        'elaborado_por' => 'nullable|string',
        'revisado_por' => 'nullable|string',
        'aprobado_por' => 'nullable|string',
        'fecha_aprobacion' => 'nullable|date',
        'estado' => 'required|string',
    ]);

    try {

        /* ============================
           MANEJO FIRMA GERENCIA
           ============================ */

        if ($request->hasFile('firma_autorizado')) {

            if ($revision->firma_autorizado && file_exists(public_path($revision->firma_autorizado))) {
                unlink(public_path($revision->firma_autorizado));
            }

            $file = $request->file('firma_autorizado');
            $filename = time() . '_' . $file->getClientOriginalName();

            $dir = public_path('storage/firmas');
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $filename);

            $validatedData['firma_autorizado'] = 'storage/firmas/' . $filename;

        } elseif ($revision->firma_autorizado) {

            // Mantener firma existente
            $validatedData['firma_autorizado'] = $revision->firma_autorizado;

        } elseif (auth()->user()->firma) {

            // Copiar firma del usuario
            $validatedData['firma_autorizado'] = auth()->user()->firma;

        } else {

            $validatedData['firma_autorizado'] = null;
        }

        /* ============================ */

        $revision->update($validatedData);

        $ultimoRegistro = RevisionDesempeno::latest('updated_at')->first();

        MovimientoRevision::create([
            'llamado_id' => $ultimoRegistro->id,
            'codigo_llamado' => $ultimoRegistro->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Reviso Gerencia',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('revision_desempeno.lista.gerencia')
            ->with('success', 'Revisión de desempeño finalizada correctamente.');

    } catch (\Exception $e) {

        Log::error('Error al actualizar gerencia: ' . $e->getMessage());

        return back()
            ->with('error', 'Error al guardar: ' . $e->getMessage())
            ->withInput();
    }
}


   public function edit($id)
    {
        $registro = RevisionDesempeno::findOrFail($id);

        $empleados = Empleado::all();

        $empleadosGestionHumana = User::where('role_id', 2)->get();

        $jefe = User::whereIn('role_id', [4,5,7,10,11,13])->get();
        $sst = User::where('role_id', 13)->get();

        return view('revision_desempeno.edit', [
            'registro' => $registro,
            'empleados' => $empleados,
            'empleadosGestionHumana' => $empleadosGestionHumana,
            'jefe' => $jefe,
            'sst' => $sst
        ]);
    }

    public function buscarFaltas($cedula)
    {
        $faltas = FaltaDisciplinaria::where('numero_documento_trabajador', $cedula)->get();

        if ($faltas->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $faltas->count(),
                'detalle_url' => route('faltas.trabajador.detalle', ['cedula' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function verFaltas($cedula)
    {
        $faltas = FaltaDisciplinaria::where('numero_documento_trabajador', $cedula)->get();

        return view('revision_desempeno.faltas_usuario', compact('faltas', 'cedula'));
    }

    public function verSanciones($cedula)
    {

         $faltas = DB::table('faltas_disciplinarias')
                    ->where('numero_documento_trabajador', $cedula)
                    ->where('sancion', '1')
                    ->get();

        return view('faltas_disciplinarias.detalle_sanciones', compact('faltas', 'cedula'));
    }

    public function verSuspenciones($cedula)
    {
        $faltas = Suspension::where('cedula', $cedula)->get();

        return view('revision_desempeno.suspenciones_usuario', compact('faltas', 'cedula'));
    }

    public function verInasistencias($cedula)
    {
        $faltas = Suspension::where('cedula', $cedula)->get();

        return view('revision_desempeno.inasistencias_usuario', compact('faltas', 'cedula'));
    }

    
    public function buscarLlamados($cedula)
    {
        $llamados = LlamadoAtencion::where('documento', $cedula)->get();

        if ($llamados->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $llamados->count(),
                'detalle_url' => route('llamados.trabajador.detalle', ['cedula' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function verLlamados($cedula)
    {
        $llamados = LlamadoAtencion::where('documento', $cedula)->get();
        return view('revision_desempeno.detalle_llamados', compact('llamados', 'cedula'));
    }


    


    public function detalleInasistencias($cedula)
    {
        $inasistencias = FaltaDisciplinaria::whereRaw('TRIM(numero_documento_trabajador) = ?', [$cedula])
            ->whereRaw('LOWER(TRIM(clase_falta)) = ?', ['inasistencia'])
            ->get();

        return view('revision.inasistencias_detalle', compact('inasistencias', 'cedula'));
    }

    public function buscarInasistencias($cedula)
    {        $inasistencias = DB::table('suspensiones')
            ->where('cedula', $cedula)            
            ->count();

        if ($inasistencias > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $inasistencias,
                'detalle_url' => route('inasistencias.trabajador.detalle', ['cedula' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function buscarSuspenciones($cedula) 
    {
            $suspensiones = DB::table('suspensiones')
            ->where('cedula', $cedula)            
            ->count();

        if ($suspensiones > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $suspensiones,
                'detalle_url' => route('suspenciones.trabajador.detalle', ['cedula' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function contarSanciones($cedula)
        {
            try {
                // Validación básica
                if (!is_numeric($cedula)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Cédula debe ser numérica'
                    ], 400);
                }

                $totalSanciones = DB::table('faltas_disciplinarias')
                    ->where('numero_documento_trabajador', $cedula)
                    ->where('sancion', '1')
                    ->count();

                return response()->json([
                    'status' => $totalSanciones > 0 ? 'found' : 'not_found',
                    'total' => $totalSanciones,
                    'detalle_url' => $totalSanciones > 0 
                        ? route('faltas.trabajador.sancion', ['cedula' => $cedula])
                        : null
                ]);

            } catch (\Exception $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Error en el servidor: ' . $e->getMessage()
                ], 500);
            }
        }

        public function generarPDF($id)
        {
            $registro = RevisionDesempeno::findOrFail($id);

            // 1. Generar PDF desde la vista con DomPDF (sin guardar en disco)
            $dompdf = Pdf::loadView('revision_desempeno.pdf_revision', compact('registro'))->setPaper('letter', 'portrait');
            $mainPdfContent = $dompdf->output(); // Contenido en memoria

            // 2. Fusionar con FPDI
            $finalPdf = new Fpdi();

            // Cargar PDF generado en memoria
            $mainPdfStream = fopen('php://memory', 'rb+');
            fwrite($mainPdfStream, $mainPdfContent);
            rewind($mainPdfStream);

            $mainPages = $finalPdf->setSourceFile($mainPdfStream);
            for ($i = 1; $i <= $mainPages; $i++) {
                $tplIdx = $finalPdf->importPage($i);
                $finalPdf->AddPage();
                $finalPdf->useTemplate($tplIdx);
            }

            // 3. Agregar la evidencia si existe
            if ($registro->pdf_evidencia && file_exists(public_path($registro->pdf_evidencia))) {
                $evidenciaPath = public_path($registro->pdf_evidencia);
                $eviPages = $finalPdf->setSourceFile($evidenciaPath);
                for ($i = 1; $i <= $eviPages; $i++) {
                    $tplIdx = $finalPdf->importPage($i);
                    $finalPdf->AddPage();
                    $finalPdf->useTemplate($tplIdx);
                }
            }

            // 4. Descargar directamente sin guardar en el servidor
            return response($finalPdf->Output('I', "Falta_{$registro->codigo}.pdf")) // 'I' = inline en navegador, 'D' = descarga
                ->header('Content-Type', 'application/pdf');
        }

        public function generarOtrosi($id)
        {
            $revision = RevisionDesempeno::findOrFail($id);
            $empleado = Empleado::where('codigo', $revision->codigo)->first();

            return view('revision_desempeno.otrosi', compact('revision', 'empleado'));
        }

        // nenviar mail con recordatorio de revision desempeño 

        public function enviarRecordatorios()
        {
            $revisiones = RevisionDesempeno::whereIn(
                'estado',
                ['gh', 'sst', 'jefe', 'gerencia']
            )->get();

            $usuarios = [];

            foreach ($revisiones as $revision) {

                $usuarioId   = null;
                $debeEnviar  = false;

                switch ($revision->estado) {

                    case 'gh':
                        $usuarioId = $revision->asignado_gh;

                        if ($revision->gh_cumple == 3) {
                            $debeEnviar = true;
                        }
                        break;

                    case 'sst':
                        $usuarioId = $revision->asignado_sst;

                        if ($revision->sst_cumple == 3) {
                            $debeEnviar = true;
                        }
                        break;

                    case 'jefe':
                        $usuarioId = $revision->jefe;

                        if ($revision->jefe_cumple == 3) {
                            $debeEnviar = true;
                        }
                        break;

                    case 'gerencia':
                        $usuarioId = $revision->asignado_gerencia;

                        if ($revision->gerencia_cumple == 3) {
                            $debeEnviar = true;
                        }
                        break;
                }

                // ❌ No enviar si no cumple condiciones
                if (!$debeEnviar || !$usuarioId) {
                    continue;
                }

                // Agrupar revisiones por usuario
                $usuarios[$usuarioId][] = $revision;
            }

            // 📧 Envío de correos
            foreach ($usuarios as $usuarioId => $revsPendientes) {

                $usuario = User::find($usuarioId);

                if ($usuario && $usuario->email) {
                    Mail::to($usuario->email)
                        ->send(new RevisionesPendientesMail(
                            $usuario,
                            collect($revsPendientes)->count()
                        ));

                }
            }

            return back()->with(
                'success',
                'Correos de recordatorio enviados correctamente.'
            );
        }


        // revision desempeño filtrado por fechas y exportar multiple pdf 

        public function reporte(Request $request)
        {

        $query = \App\Models\RevisionDesempeno::query();

        if($request->fecha_inicio && $request->fecha_fin){
            $query->whereBetween(
                'fecha_solicitud',
                [$request->fecha_inicio, $request->fecha_fin]
            );
        }

        if($request->estado){
            $query->where('estado', $request->estado);
        }

        $registros = $query->orderByDesc('fecha_solicitud')->paginate(10);

        return view(
            'revision_desempeno.reporte',
            compact('registros')
        );

        }

        public function generarPdfSeleccion(Request $request)
        {

        $ids = $request->ids;

        if(!$ids){

            return back()->with('error','No seleccionaste registros');

            }

        $registros = \App\Models\RevisionDesempeno::whereIn('id',$ids)->get();

        $pdf = Pdf::loadView(
            'revision_desempeno.pdf_multiple',
            compact('registros')
            );

        return $pdf->stream('revisiones.pdf');

        }

        public function pdfRango(Request $request)
    {

        $fechaInicio = $request->fecha_inicio;
        $fechaFin = $request->fecha_fin;
        $estado = $request->estado;

        $query = \App\Models\RevisionDesempeno::query();

        $query->whereBetween('fecha_solicitud', [$fechaInicio, $fechaFin]);

        if($estado){
            $query->where('estado',$estado);
        }

        $registros = $query->orderBy('fecha_solicitud')->get();

        if($registros->isEmpty()){
            return back()->with('error','No hay registros en ese rango');
        }

        $pdf = Pdf::loadView(
            'revision_desempeno.pdf_multiple',
            compact('registros')
        );

        $pdf->setPaper('letter');

        return $pdf->stream('revisiones_desempeno.pdf');
    }


}
