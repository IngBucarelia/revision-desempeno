<?php

namespace App\Http\Controllers;

use App\Models\ClaseFalta;
use App\Models\Empleado;
use App\Models\FaltaDisciplinaria;
use App\Models\LlamadoAtencion;
use App\Models\MovimientoLlamado;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Facades\Log;

class LlamadoAtencionController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->input('tab') === 'movimientos' ? 'movimientos' : 'llamados';

        $search = trim((string) $request->input('search', ''));
        $claseFalta = trim((string) $request->input('clase_falta', ''));
        $estado = trim((string) $request->input('estado', ''));
        $anio = trim((string) $request->input('anio', ''));

        $llamados = LlamadoAtencion::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('documento', 'LIKE', "%{$search}%")
                        ->orWhere('codigo', 'LIKE', "%{$search}%")
                        ->orWhere('asunto', 'LIKE', "%{$search}%");
                });
            })
            ->when($claseFalta !== '', function ($query) use ($claseFalta) {
                $query->where('clase_falta', $claseFalta);
            })
            ->when($estado !== '', function ($query) use ($estado) {
                $query->where('estado', (int) $estado);
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_notificacion', (int) $anio);
            })
            ->orderByDesc('fecha_notificacion')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'llamados']);

        $llamados->withPath(route('llamados_atencion.index'));

        $documentosPagina = $llamados->pluck('documento')
            ->map(fn ($documento) => trim((string) $documento))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $faltasPorTrabajador = empty($documentosPagina)
            ? collect()
            : FaltaDisciplinaria::query()
                ->whereIn('numero_documento_trabajador', $documentosPagina)
                ->where('estado', '!=', 0)
                ->selectRaw('numero_documento_trabajador, COUNT(*) as total_faltas')
                ->groupBy('numero_documento_trabajador')
                ->pluck('total_faltas', 'numero_documento_trabajador');

        $movSearch = trim((string) $request->input('mov_search', ''));
        $movAccion = trim((string) $request->input('mov_accion', ''));
        $movAnio = trim((string) $request->input('mov_anio', ''));

        $movimientos = MovimientoLlamado::query()
            ->with(['llamado', 'usuario'])
            ->when($movSearch !== '', function ($query) use ($movSearch) {
                $query->where(function ($query) use ($movSearch) {
                    $query->where('codigo_llamado', 'LIKE', "%{$movSearch}%")
                        ->orWhere('accion', 'LIKE', "%{$movSearch}%")
                        ->orWhereHas('usuario', function ($usuarioQuery) use ($movSearch) {
                            $usuarioQuery->where('name', 'LIKE', "%{$movSearch}%");
                        });
                });
            })
            ->when($movAccion !== '', function ($query) use ($movAccion) {
                $query->where('accion', $movAccion);
            })
            ->when($movAnio !== '' && ctype_digit($movAnio), function ($query) use ($movAnio) {
                $query->whereYear('fecha_hora', (int) $movAnio);
            })
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page_mov')
            ->withQueryString()
            ->appends(['tab' => 'movimientos']);

        $movimientos->withPath(route('llamados_atencion.index'));

        $totalLlamados = LlamadoAtencion::query()->count();
        $pendientes = LlamadoAtencion::query()->where('estado', 3)->count();
        $recibidos = LlamadoAtencion::query()->where('estado', 4)->count();
        $totalMovimientos = MovimientoLlamado::query()->count();

        $anios = LlamadoAtencion::query()
            ->whereNotNull('fecha_notificacion')
            ->selectRaw('YEAR(fecha_notificacion) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $clasesFalta = ClaseFalta::query()
            ->orderBy('nombre')
            ->pluck('nombre');

        $estados = [
            1 => 'Importado masivamente',
            3 => 'Pendiente recibido',
            4 => 'Recibido confirmado',
        ];

        $acciones = MovimientoLlamado::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

        $jefes = User::query()
            ->whereIn('role_id', [4, 5, 7, 10, 11, 13])
            ->orderBy('name')
            ->get(['id', 'name']);

        $editId = session('edit_llamado_id') ?? $request->input('editar');
        $editRecord = $editId ? LlamadoAtencion::find($editId) : null;

        return view('llamados_atencion.index', compact(
            'llamados',
            'faltasPorTrabajador',
            'movimientos',
            'clasesFalta',
            'jefes',
            'anios',
            'estados',
            'acciones',
            'search',
            'claseFalta',
            'estado',
            'anio',
            'movSearch',
            'movAccion',
            'movAnio',
            'activeTab',
            'totalLlamados',
            'pendientes',
            'recibidos',
            'totalMovimientos',
            'editRecord'
        ));
    }

    public function create(Request $request)
    {
        return redirect()->route('llamados_atencion.index', [
            'nuevo' => 1,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'codigo' => ['required', 'string', 'max:50'],
                'documento' => ['required', 'string', 'max:50'],
                'trabajador' => ['required', 'string', 'max:255'],
                'clase_falta' => ['required', 'string', 'max:100'],
                'labor' => ['required', 'string', 'max:255'],
                'fecha_notificacion' => ['required', 'date'],
                'fecha_falta' => ['required', 'date'],
                'asunto' => ['required', 'string', 'max:255'],
                'descripcion_falta' => ['required', 'string'],
                'observaciones' => ['nullable', 'string'],
                'documento_notificacion' => ['required', 'string', 'max:50'],
                'nombre_notificacion' => ['required', 'string', 'max:255'],
                'cargo' => ['required', 'string', 'max:100'],
                'jefe' => ['required', 'integer', 'exists:users,id'],
                'estado' => ['nullable', 'integer'],
                'pdf_evidencia' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            ],
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'create')
                ->withInput()
                ->with('nuevo', 1);
        }

        $empleado = Empleado::where('codigo', $request->documento)->first();
        if (!$empleado) {
            return redirect()
                ->back()
                ->withErrors(['documento' => 'El número de documento del empleado no está registrado.'], 'create')
                ->withInput()
                ->with('nuevo', 1);
        }

        $empleado2 = Empleado::where('codigo', $request->documento_notificacion)->first();
        if (!$empleado2) {
            return redirect()
                ->back()
                ->withErrors(['documento_notificacion' => 'El número de documento de quien notifica no está registrado.'], 'create')
                ->withInput()
                ->with('nuevo', 1);
        }

        $data = $validator->validated();
        $data['usuario_id'] = Auth::id();
        $data['estado'] = $request->integer('estado', 3);

        if ($request->hasFile('pdf_evidencia')) {
            $pdf = $request->file('pdf_evidencia');
            $pdfName = time() . '_' . $pdf->getClientOriginalName();
            $pdf->move(public_path('storage/pdfs_llamados'), $pdfName);
            $data['pdf_evidencia'] = 'storage/pdfs_llamados/' . $pdfName;
        }

        $llamado = LlamadoAtencion::create($data);

        MovimientoLlamado::create([
            'llamado_id' => $llamado->id,
            'codigo_llamado' => (string) $llamado->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Creación',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('llamados_atencion.index')
            ->with('success', 'Llamado de atención registrado correctamente.');
    }

    public function edit($id)
    {
        LlamadoAtencion::findOrFail($id);

        return redirect()->route('llamados_atencion.index', ['editar' => $id]);
    }

    public function update(Request $request, $id)
    {
        $llamado = LlamadoAtencion::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            [
                'documento' => ['required', 'string', 'max:50'],
                'trabajador' => ['required', 'string', 'max:255'],
                'clase_falta' => ['required', 'string', 'max:100'],
                'labor' => ['required', 'string', 'max:255'],
                'fecha_notificacion' => ['required', 'date'],
                'fecha_falta' => ['required', 'date'],
                'asunto' => ['required', 'string', 'max:255'],
                'descripcion_falta' => ['required', 'string'],
                'documento_notificacion' => ['required', 'string', 'max:50'],
                'nombre_notificacion' => ['required', 'string', 'max:255'],
                'cargo' => ['required', 'string', 'max:100'],
                'jefe' => ['required', 'integer', 'exists:users,id'],
                'pdf_evidencia' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            ],
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_llamado_id', $llamado->id);
        }

        $data = $validator->validated();

        if ($request->hasFile('pdf_evidencia')) {
            if ($llamado->pdf_evidencia && file_exists(public_path($llamado->pdf_evidencia))) {
                unlink(public_path($llamado->pdf_evidencia));
            }
            $pdf = $request->file('pdf_evidencia');
            $pdfName = time() . '_' . $pdf->getClientOriginalName();
            $pdf->move(public_path('storage/pdfs_llamados'), $pdfName);
            $data['pdf_evidencia'] = 'storage/pdfs_llamados/' . $pdfName;
        }

        $llamado->update($data);

        MovimientoLlamado::create([
            'llamado_id' => $llamado->id,
            'codigo_llamado' => (string) $llamado->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Edición',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('llamados_atencion.index')
            ->with('success', 'Llamado de atención actualizado correctamente.');
    }

    public function destroy($id)
    {
        $llamado = LlamadoAtencion::findOrFail($id);

        MovimientoLlamado::create([
            'llamado_id' => $llamado->id,
            'codigo_llamado' => (string) $llamado->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Desactivación',
            'fecha_hora' => Carbon::now(),
        ]);

        $llamado->update(['estado' => 0]);

        return redirect()
            ->route('llamados_atencion.index')
            ->with('success', 'Llamado de atención desactivado correctamente.');
    }

    public function detalle($id)
    {
        $proceso = LlamadoAtencion::findOrFail($id);
        return view('llamados_atencion.detalle', compact('proceso'));
    }

    public function generarPDF($id)
    {
        $proceso = LlamadoAtencion::findOrFail($id);

        $empleado = Empleado::where('codigo', $proceso->documento)->first();
        $rolEmpleado = $empleado->rol ?? 'Rol no registrado';

        $dompdf = Pdf::loadView(
            'llamados_atencion.pdf_llamado',
            compact('proceso', 'rolEmpleado')
        )->setPaper('letter', 'portrait');

        $mainPdfContent = $dompdf->output();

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

        if ($proceso->pdf_evidencia && file_exists(public_path($proceso->pdf_evidencia))) {
            $evidenciaPath = public_path($proceso->pdf_evidencia);
            $tempPath = storage_path('app/temp_evi_' . uniqid() . '.pdf');

            $cmd = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH -sOutputFile="
                . escapeshellarg($tempPath) . " "
                . escapeshellarg($evidenciaPath);

            exec($cmd);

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
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }
            }
        }

        return response(
            $finalPdf->Output('I', "Falta_{$proceso->codigo}.pdf")
        )->header('Content-Type', 'application/pdf');
    }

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
            $llamado->estado = 4;
            $llamado->save();
        }

        return redirect()
            ->route('llamados_atencion.index')
            ->with('success', 'Recibido cargado y confirmado correctamente.');
    }

    public function buscar()
    {
        return view('llamados_atencion.buscar');
    }

    public function buscarllamados(Request $request)
    {
        $request->validate([
            'documento' => 'required|numeric',
        ]);

        $documento = $request->input('documento');
        $procesos = LlamadoAtencion::where('documento', $documento)->get();

        return view('llamados_atencion.listado', compact('procesos', 'documento'));
    }

    public function reporte(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $firma_notificacion = trim((string) $request->input('firma_notificacion', ''));
        $anio = trim((string) $request->input('anio', ''));

        $registros = LlamadoAtencion::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('documento', 'LIKE', "%{$search}%")
                        ->orWhere('codigo', 'LIKE', "%{$search}%")
                        ->orWhere('asunto', 'LIKE', "%{$search}%");
                });
            })
            ->when($request->filled('fecha_inicio') && $request->filled('fecha_fin'), function ($query) use ($request) {
                $query->whereBetween('fecha_falta', [$request->fecha_inicio, $request->fecha_fin]);
            })
            ->when($firma_notificacion !== '', function ($query) use ($firma_notificacion) {
                $query->where('firma_notificacion', $firma_notificacion);
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_notificacion', (int) $anio);
            })
            ->with('jefeUsuario')
            ->orderByDesc('fecha_falta')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $totalLlamados = LlamadoAtencion::query()->count();
        $llamadosFirmados = LlamadoAtencion::query()->where('firma_notificacion', 'si')->count();
        $llamadosPendientes = LlamadoAtencion::query()
            ->where(function ($query) {
                $query->where('firma_notificacion', '!=', 'si')
                    ->orWhereNull('firma_notificacion');
            })
            ->count();

        $anios = LlamadoAtencion::query()
            ->whereNotNull('fecha_notificacion')
            ->selectRaw('YEAR(fecha_notificacion) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $currentPage = $registros->currentPage();
        $lastPage = $registros->lastPage();
        $pageStart = max(1, $currentPage - 2);
        $pageEnd = min($lastPage, $currentPage + 2);

        return view('llamados_atencion.reporte', compact(
            'registros',
            'totalLlamados',
            'llamadosFirmados',
            'llamadosPendientes',
            'search',
            'firma_notificacion',
            'anio',
            'anios',
            'currentPage',
            'lastPage',
            'pageStart',
            'pageEnd'
        ));
    }

    public function generarPdfSeleccion(Request $request)
    {
        $ids = $request->ids;

        if (!$ids) {
            return back()->with('error', 'No seleccionaste registros para el PDF');
        }

        $registros = LlamadoAtencion::whereIn('id', $ids)
            ->with('jefeUsuario')
            ->get();

        $pdf = Pdf::loadView(
            'llamados_atencion.pdf_multiple',
            compact('registros')
        );

        return $pdf->stream('reporte_llamados_atencion.pdf');
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'codigo.required' => 'Ingresa el código.',
            'codigo.max' => 'El código no puede superar los 50 caracteres.',
            'documento.required' => 'Ingresa el número de documento.',
            'documento.max' => 'El documento no puede superar los 50 caracteres.',
            'trabajador.required' => 'Ingresa el nombre del trabajador.',
            'trabajador.max' => 'El nombre del trabajador no puede superar los 255 caracteres.',
            'clase_falta.required' => 'Selecciona la clase de falta.',
            'clase_falta.max' => 'La clase de falta no puede superar los 100 caracteres.',
            'labor.required' => 'Ingresa la labor.',
            'labor.max' => 'La labor no puede superar los 255 caracteres.',
            'fecha_notificacion.required' => 'Selecciona la fecha de notificación.',
            'fecha_notificacion.date' => 'La fecha de notificación no es válida.',
            'fecha_falta.required' => 'Selecciona la fecha de falta.',
            'fecha_falta.date' => 'La fecha de falta no es válida.',
            'asunto.required' => 'Ingresa el asunto.',
            'asunto.max' => 'El asunto no puede superar los 255 caracteres.',
            'descripcion_falta.required' => 'Ingresa la descripción de la falta.',
            'documento_notificacion.required' => 'Ingresa el documento de quien notifica.',
            'documento_notificacion.max' => 'El documento de quien notifica no puede superar los 50 caracteres.',
            'nombre_notificacion.required' => 'Ingresa el nombre de quien notifica.',
            'nombre_notificacion.max' => 'El nombre de quien notifica no puede superar los 255 caracteres.',
            'cargo.required' => 'Ingresa el cargo de quien notifica.',
            'cargo.max' => 'El cargo no puede superar los 100 caracteres.',
            'jefe.required' => 'Selecciona el jefe.',
            'jefe.exists' => 'El jefe seleccionado no es válido.',
            'pdf_evidencia.file' => 'La evidencia debe ser un archivo.',
            'pdf_evidencia.mimes' => 'La evidencia debe ser un archivo PDF.',
            'pdf_evidencia.max' => 'La evidencia no puede superar los 10 MB.',
        ];
    }
}
