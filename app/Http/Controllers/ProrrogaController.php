<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Prorroga;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class ProrrogaController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $vencimiento = trim((string) $request->input('vencimiento', ''));

        $hoy = Carbon::today();
        $limitePorVencer = Carbon::today()->addDays(30);

        $prorrogas = Prorroga::query()
            ->with('empleado')
            ->where('estado', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('codigo', 'LIKE', "%{$search}%")
                        ->orWhere('cedula', 'LIKE', "%{$search}%")
                        ->orWhere('causa_terminacion_contrato', 'LIKE', "%{$search}%")
                        ->orWhereHas('empleado', function ($empleadoQuery) use ($search) {
                            $empleadoQuery->where('nombre', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->when($vencimiento === 'vigente', function ($query) use ($limitePorVencer) {
                $query->whereDate('vence_prorroga', '>', $limitePorVencer->toDateString());
            })
            ->when($vencimiento === 'por_vencer', function ($query) use ($hoy, $limitePorVencer) {
                $query->whereDate('vence_prorroga', '>=', $hoy->toDateString())
                    ->whereDate('vence_prorroga', '<=', $limitePorVencer->toDateString());
            })
            ->when($vencimiento === 'vencida', function ($query) use ($hoy) {
                $query->whereDate('vence_prorroga', '<', $hoy->toDateString());
            })
            ->orderByDesc('vence_prorroga')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $prorrogas->withPath(route('prorrogas.index'));

        $base = Prorroga::query()->where('estado', 1);

        $totalActivas = (clone $base)->count();
        $vigentes = (clone $base)
            ->whereDate('vence_prorroga', '>', $limitePorVencer->toDateString())
            ->count();
        $porVencer = (clone $base)
            ->whereDate('vence_prorroga', '>=', $hoy->toDateString())
            ->whereDate('vence_prorroga', '<=', $limitePorVencer->toDateString())
            ->count();
        $vencidas = (clone $base)
            ->whereDate('vence_prorroga', '<', $hoy->toDateString())
            ->count();

        $empleados = Empleado::query()
            ->where('estado', 1)
            ->orderBy('nombre')
            ->get(['codigo', 'nombre']);

        $editId = session('edit_prorroga_id') ?? $request->input('editar');
        $editRecord = $editId ? Prorroga::with('empleado')->find($editId) : null;

        return view('prorrogas.index', compact(
            'prorrogas',
            'empleados',
            'search',
            'vencimiento',
            'totalActivas',
            'vigentes',
            'porVencer',
            'vencidas',
            'editRecord'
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

        $prorroga = new Prorroga($validated);
        $prorroga->codigo = $this->nextCodigo();
        $prorroga->estado = 1;
        $prorroga->save();

        return redirect()
            ->route('prorrogas.index')
            ->with('success', 'Prórroga registrada correctamente.');
    }

    public function show($id)
    {
        return redirect()->route('prorrogas.index');
    }

    public function edit(Request $request, $id)
    {
        return $this->index($request->merge(['editar' => $id]));
    }

    public function update(Request $request, $id)
    {
        $prorroga = Prorroga::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            $this->rules(),
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_prorroga_id', $prorroga->id);
        }

        $prorroga->update($validator->validated());

        return redirect()
            ->route('prorrogas.index')
            ->with('success', 'Prórroga actualizada correctamente.');
    }

    public function destroy($id)
    {
        $prorroga = Prorroga::findOrFail($id);
        $prorroga->estado = 0;
        $prorroga->save();

        return redirect()
            ->route('prorrogas.index')
            ->with('success', 'Prórroga eliminada correctamente.');
    }

    public function buscarPorCedula($cedula)
    {
        $prorrogas = Prorroga::where('cedula', $cedula)
            ->where('estado', 1)
            ->orderByDesc('vence_prorroga')
            ->get();

        if ($prorrogas->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $prorrogas->count(),
                'ultima_fecha' => $prorrogas->first()->vence_prorroga,
                'detalle_url' => url("/prorrogas/detalle/{$cedula}"),
            ]);
        }

        return response()->json(['status' => 'not_found']);
    }

    public function detalle($cedula)
    {
        $empleado = Empleado::where('codigo', $cedula)->first();
        $prorrogas = Prorroga::where('cedula', $cedula)
            ->where('estado', 1)
            ->orderByDesc('vence_prorroga')
            ->get();

        return view('prorrogas.detalle', compact('empleado', 'prorrogas'));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'cedula' => ['required', 'string', 'exists:empleados,codigo'],
            'preaviso' => ['required', 'boolean'],
            'fecha_preaviso' => ['nullable', 'date'],
            'inicio_prorroga' => ['required', 'date'],
            'vence_prorroga' => ['required', 'date', 'after_or_equal:inicio_prorroga'],
            'causa_terminacion_contrato' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'cedula.required' => 'Selecciona el empleado.',
            'cedula.exists' => 'El empleado seleccionado no está registrado.',
            'preaviso.required' => 'Indica si hubo preaviso.',
            'preaviso.boolean' => 'El valor del preaviso no es válido.',
            'fecha_preaviso.date' => 'La fecha de preaviso no es válida.',
            'inicio_prorroga.required' => 'Selecciona la fecha de inicio de la prórroga.',
            'inicio_prorroga.date' => 'La fecha de inicio no es válida.',
            'vence_prorroga.required' => 'Selecciona la fecha de vencimiento.',
            'vence_prorroga.date' => 'La fecha de vencimiento no es válida.',
            'vence_prorroga.after_or_equal' => 'La fecha de vencimiento no puede ser anterior al inicio.',
            'causa_terminacion_contrato.max' => 'La causa no puede superar los 255 caracteres.',
        ];
    }

    private function nextCodigo(): string
    {
        $ultimoCodigo = Prorroga::query()->orderByDesc('id')->value('codigo');
        $numero = 1;

        if ($ultimoCodigo && preg_match('/(\d+)$/', (string) $ultimoCodigo, $matches)) {
            $numero = (int) $matches[1] + 1;
        }

        return 'PRR-' . str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }
}
