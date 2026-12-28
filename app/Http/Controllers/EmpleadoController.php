<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Empleado;
use App\Models\DetalleEmpleado;
use App\Models\EntidadPension;
use App\Models\EntidadEps;
use App\Models\EntidadCesantias;
use App\Models\EntidadCajaComp;
use App\Models\EntidadArp;
use App\Models\Banco;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmpleadoController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $rol = trim((string) $request->input('rol', ''));

        $empleados = Empleado::query()
            ->where('estado', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nombre', 'LIKE', "%{$search}%")
                        ->orWhere('correo', 'LIKE', "%{$search}%")
                        ->orWhere('codigo', 'LIKE', "%{$search}%")
                        ->orWhere('telefono', 'LIKE', "%{$search}%")
                        ->orWhere('labor', 'LIKE', "%{$search}%")
                        ->orWhere('rol', 'LIKE', "%{$search}%");
                });
            })
            ->when($rol !== '', fn ($query) => $query->where('rol', $rol))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        $empleados->withPath(route('empleados.index'));

        $roles = Empleado::query()
            ->where('estado', 1)
            ->whereNotNull('rol')
            ->where('rol', '<>', '')
            ->distinct()
            ->orderBy('rol')
            ->pluck('rol');

        $labores = Empleado::query()
            ->where('estado', 1)
            ->whereNotNull('labor')
            ->where('labor', '<>', '')
            ->distinct()
            ->orderBy('labor')
            ->pluck('labor');

        $estadosCiviles = Empleado::query()
            ->where('estado', 1)
            ->whereNotNull('estado_civil')
            ->where('estado_civil', '<>', '')
            ->distinct()
            ->orderBy('estado_civil')
            ->pluck('estado_civil');

        $jefeIds = Empleado::query()
            ->whereNotNull('id_jefe')
            ->where('id_jefe', '<>', '')
            ->distinct()
            ->pluck('id_jefe');

        $jefes = Empleado::query()
            ->where(function ($query) use ($jefeIds) {
                $query->whereIn('id', $jefeIds)
                    ->orWhere(function ($query) {
                        $query->where('estado', 1)
                            ->where(function ($query) {
                                $query->where('rol', 'like', '%jefe%')
                                    ->orWhere('rol', 'like', '%gerente%')
                                    ->orWhere('rol', 'like', '%director%')
                                    ->orWhere('rol', 'like', '%coordinador%')
                                    ->orWhere('rol', 'like', '%supervisor%')
                                    ->orWhere('rol', 'like', '%mayordomo%');
                            });
                    });
            })
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'rol', 'estado']);

        $totalActivos = Empleado::where('estado', 1)->count();
        $totalRoles = $roles->count();
        $totalLabores = $labores->count();
        $conJefe = Empleado::where('estado', 1)
            ->whereNotNull('id_jefe')
            ->where('id_jefe', '<>', '')
            ->count();

        $jefeNames = Empleado::query()
            ->whereIn('id', $empleados->pluck('id_jefe')->filter()->unique())
            ->pluck('nombre', 'id');

        $editId = session('edit_empleado_id') ?? $request->input('editar');
        $editEmpleado = $editId ? Empleado::find($editId) : null;

        return view('empleados.index', compact(
            'empleados',
            'roles',
            'labores',
            'estadosCiviles',
            'jefes',
            'jefeNames',
            'totalActivos',
            'totalRoles',
            'totalLabores',
            'conJefe',
            'search',
            'rol',
            'editEmpleado'
        ));
    }

    public function create(Request $request)
    {
        return $this->index($request->merge(['nuevo' => 1]));
    }

    public function store(Request $request)
    {
        $validated = $request->validateWithBag(
            'create',
            $this->rules(),
            $this->validationMessages()
        );

        $empleado = new Empleado($validated);
        $empleado->estado = 1;
        $empleado->save();

        return redirect()
            ->route('empleados.index')
            ->with('success', 'Empleado registrado correctamente.');
    }

    public function edit(Request $request, $id)
    {
        return $this->index($request->merge(['editar' => $id]));
    }

    public function update(Request $request, $id)
    {
        $empleado = Empleado::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            $this->rules($empleado),
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_empleado_id', $empleado->id);
        }

        $data = $validator->validated();

        if (array_key_exists('id_jefe', $data) && ($data['id_jefe'] === null || $data['id_jefe'] === '')) {
            // No se borra la referencia existente si el formulario no envía un jefe.
            unset($data['id_jefe']);
        }

        $empleado->update($data);

        return redirect()
            ->route('empleados.index')
            ->with('success', 'Empleado actualizado correctamente.');
    }

    public function destroy($id)
    {
        $empleado = Empleado::findOrFail($id);
        $empleado->estado = 0;
        $empleado->save();

        return redirect()
            ->route('empleados.index')
            ->with('success', 'Empleado eliminado correctamente.');
    }

    /**
     * Reglas de validación compartidas por creación y edición de empleados.
     *
     * @return array<string, mixed>
     */
    private function rules(?Empleado $empleado = null): array
    {
        $id = $empleado?->id;

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('empleados', 'codigo')->ignore($id)],
            'nombre' => ['required', 'string', 'max:255'],
            'fecha_ingreso' => ['required', 'date'],
            'fecha_terminacion' => ['nullable', 'date', 'after_or_equal:fecha_ingreso'],
            'periodo_prueba' => ['nullable', 'date', 'after_or_equal:fecha_ingreso'],
            'numero_contrato' => ['nullable', 'string', 'max:50'],
            'correo' => ['required', 'string', 'email', 'max:255', Rule::unique('empleados', 'correo')->ignore($id)],
            'telefono' => ['required', 'string', 'max:20'],
            'estado_civil' => ['required', 'string', 'max:40'],
            'labor' => ['required', 'string', 'max:100'],
            'rol' => ['required', 'string', 'max:100'],
            'id_jefe' => $empleado
                ? [
                    'nullable',
                    'integer',
                    'not_in:' . $empleado->id,
                    function (string $attribute, mixed $value, \Closure $fail) use ($empleado) {
                        if ($value === null || $value === '') {
                            return;
                        }

                        // Se conserva la referencia histórica aunque ya no exista el registro.
                        if ((int) $value === (int) $empleado->id_jefe) {
                            return;
                        }

                        if (! Empleado::whereKey($value)->exists()) {
                            $fail('El jefe seleccionado no es válido.');
                        }
                    },
                ]
                : ['required', 'integer', 'exists:empleados,id'],
        ];
    }

    /**
     * Mensajes de validación en español para el módulo de empleados.
     *
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'codigo.required' => 'Ingresa el número de documento del empleado.',
            'codigo.unique' => 'Ya existe un empleado con ese número de documento.',
            'nombre.required' => 'Ingresa el nombre completo del empleado.',
            'fecha_ingreso.required' => 'Selecciona la fecha de ingreso.',
            'fecha_ingreso.date' => 'La fecha de ingreso no es válida.',
            'fecha_terminacion.after_or_equal' => 'La fecha de terminación no puede ser anterior a la fecha de ingreso.',
            'periodo_prueba.after_or_equal' => 'El fin del periodo de prueba no puede ser anterior a la fecha de ingreso.',
            'correo.required' => 'Ingresa el correo electrónico del empleado.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.unique' => 'Ya existe un empleado registrado con ese correo.',
            'telefono.required' => 'Ingresa el número de teléfono.',
            'estado_civil.required' => 'Selecciona o escribe el estado civil.',
            'labor.required' => 'Ingresa el cargo o labor.',
            'rol.required' => 'Selecciona o escribe el rol del empleado.',
            'id_jefe.required' => 'Selecciona el jefe inmediato.',
            'id_jefe.exists' => 'El jefe seleccionado no es válido.',
            'id_jefe.not_in' => 'Un empleado no puede ser su propio jefe inmediato.',
        ];
    }


    public function verDetalle($id)
    {
        $empleado = Empleado::findOrFail($id);
        $detalle = DetalleEmpleado::where('empleado_id', $id)->first();

       

        return view('empleados.detalle', compact('empleado', 'detalle'));
    }


    public function crearDetalle($id)
    {   
        $empleado = Empleado::findOrFail($id);
        $bancos = Banco::all();
        $pensiones = EntidadPension::all();
        $eps = EntidadEps::all();
        $cesantias = EntidadCesantias::all();
        $cajas = EntidadCajaComp::all();
        $arps = EntidadArp::all();
    
        return view('empleados.crear_detalle', compact('empleado', 'bancos', 'pensiones', 'eps', 'cesantias', 'cajas', 'arps'));
    }
    

    public function detalle($id)
    {
        $empleado = Empleado::findOrFail($id);
        $detalle = DetalleEmpleado::where('empleado_id', $id)->first();
    
        // Si $detalle no existe o si sus campos son null, redirigir a la creación
        if (!$detalle || empty($detalle->toArray())) {
            return redirect()->route('empleados.detalle.guardar', $id);
        }
    
        return view('empleados.detalle', compact('empleado', 'detalle'));
    }

    public function mostrarFormularioDetalle($id)
    {
        // Obtener el empleado para mostrar su información básica
        $empleado = Empleado::findOrFail($id);
        
        return view('empleados.crear_detalle', compact('empleado'));
    }

    public function guardarDetalle(Request $request, $id)
    {
        // Validar datos
        $request->validate([
            'id_entidad_pension' => 'required',
            'id_entidad_eps' => 'required',
            'id_entidad_cesantias' => 'required',
            'id_entidad_caja_comp' => 'required',
            'id_entidad_arp' => 'required',
            'fecha_ingreso_ley50' => 'required|date',
            'fecha_prima_hasta' => 'required|date',
            'fecha_vacaciones_hasta' => 'required|date',
            'fecha_ultimo_aumento' => 'required|date',
            'fecha_ultimas_vacaciones' => 'required|date',
            'fecha_ultima_pension' => 'required|date',
            'cuenta_bancaria' => 'required',
            'id_banco' => 'required',
            'indicador_forma_pago' => 'required',
            'direccion' => 'required',
            'fecha_nacimiento' => 'required|date',
            'lugar_nacimiento' => 'required',
            'camisa' => 'required',
            'pantalon' => 'required',
            'zapatos' => 'required',
        ]);

        // Guardar los datos en la tabla `detalle_empleado`
        DetalleEmpleado::create([
            'empleado_id' => $id,
            'id_entidad_pension' => $request->id_entidad_pension,
            'id_entidad_eps' => $request->id_entidad_eps,
            'id_entidad_cesantias' => $request->id_entidad_cesantias,
            'id_entidad_caja_comp' => $request->id_entidad_caja_comp,
            'id_entidad_arp' => $request->id_entidad_arp,
            'fecha_ingreso_ley50' => $request->fecha_ingreso_ley50,
            'fecha_prima_hasta' => $request->fecha_prima_hasta,
            'fecha_vacaciones_hasta' => $request->fecha_vacaciones_hasta,
            'fecha_ultimo_aumento' => $request->fecha_ultimo_aumento,
            'fecha_ultimas_vacaciones' => $request->fecha_ultimas_vacaciones,
            'fecha_ultima_pension' => $request->fecha_ultima_pension,
            'cuenta_bancaria' => $request->cuenta_bancaria,
            'id_banco' => $request->id_banco,
            'indicador_forma_pago' => $request->indicador_forma_pago,
            'direccion' => $request->direccion,
            'fecha_nacimiento' => $request->fecha_nacimiento,
            'lugar_nacimiento' => $request->lugar_nacimiento,
            'camisa' => $request->camisa,
            'pantalon' => $request->pantalon,
            'zapatos' => $request->zapatos,
        ]);

        // Redirigir a la vista de detalles
        return redirect()->route('empleados.detalle', $id)->with('success', 'Información guardada correctamente');
    }

        
    public function show($id)
    {
        return redirect()->route('empleados.index');
    }



    public function buscarPorDocumento($documento)
    {
        $empleado = Empleado::where('codigo', $documento)->first();

        if ($empleado) {
            $gestacion = \App\Models\EstadoGestacion::query()
                ->where('cedula', $empleado->codigo)
                ->where('activo', true)
                ->where('caso', '!=', 'NACIO')
                ->latest('id')
                ->first();

            return response()->json([
                'status' => 'found',
                'empleado' => $empleado,
                'gestacion' => $gestacion ? [
                    'nombre_esposa' => $gestacion->nombre_esposa,
                    'fecha_documento' => $gestacion->fecha_documento,
                ] : null,
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }


    //mostrar informacion del empleado 

    public function miPerfil()
    {
        $usuario = Auth::user();

        // Buscar el empleado asociado por el campo `codigo` que sea igual a la cédula del usuario
        $empleado = Empleado::where('codigo', $usuario->cedula)->first();

        if (!$empleado) {
            return back()->with('error', 'No se encontró información del empleado asociado.');
        }

        $codigo = $empleado->codigo;
        $jefeNombre = $empleado->id_jefe
            ? (Empleado::find($empleado->id_jefe)?->nombre ?? 'No asignado')
            : 'No asignado';

        $llamados = \App\Models\LlamadoAtencion::where('documento', $codigo)
            ->where('estado', '!=', 0)
            ->orderByDesc('id')
            ->get();
        $faltas = \App\Models\FaltaDisciplinaria::where('numero_documento_trabajador', $codigo)
            ->where('estado', '!=', 0)
            ->orderByDesc('id')
            ->get();
        $suspenciones = \App\Models\Suspension::where('cedula', $codigo)
            ->where('estado', '!=', 0)
            ->orderByDesc('id')
            ->get();
        $sanciones = \App\Models\Inasistencia::where('cedula', $codigo)
            ->where('estado', '!=', 0)
            ->orderByDesc('id')
            ->get();

        return view('empleados.perfil', compact('usuario', 'empleado', 'jefeNombre', 'llamados', 'faltas', 'suspenciones', 'sanciones'));
    }

    public function detalleEmpleado($id)
    {
        $empleado = Empleado::findOrFail($id);

        $llamados = \App\Models\LlamadoAtencion::where('documento', $empleado->codigo)
              ->where('estado', 1)
              ->orderBy('created_at', 'desc')
              ->get();

        $faltas = \App\Models\FaltaDisciplinaria::where('numero_documento_trabajador', $empleado->codigo)
        ->where('estado', '!=', 0)
        ->orderBy('created_at', 'desc')
        ->get();
        $faltasSancionadas = \App\Models\FaltaDisciplinaria::query()
            ->where('numero_documento_trabajador', $empleado->codigo)
            ->where('estado', '!=', 0);

        if (DisciplinaryWorkflow::enabled()) {
            $faltasSancionadas->where(function ($query) {
                $query
                    ->where(function ($newQuery) {
                        $newQuery
                            ->where('workflow_version', 2)
                            ->where('estado', 6)
                            ->where('resultado_final', 'sanction');
                    })
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery
                            ->where(function ($versionQuery) {
                                $versionQuery
                                    ->whereNull('workflow_version')
                                    ->orWhere('workflow_version', 1);
                            })
                            ->where('sancion', 1);
                    });
            });
        } else {
            $faltasSancionadas->where('sancion', 1);
        }

        $sanciones = \App\Models\Suspension::whereIn(
            'codigo_falta',
            $faltasSancionadas->pluck('id')
        )->get();

        $suspenciones = \App\Models\Suspension::where('cedula', $empleado->codigo)->get();

        return view('empleados.detalle_general', compact('empleado', 'llamados', 'faltas', 'sanciones', 'suspenciones'));
    }

    public function empleadosPorRol()
        {
            $empleadosPorRol = \App\Models\Empleado::orderBy('rol')->get()->groupBy('rol');
            return view('empleados.por_rol', compact('empleadosPorRol'));
        }



    

}
