<?php

namespace App\Http\Controllers;

use App\Models\MovimientoProceso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MovimientoProcesoController extends Controller {

    public function index(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', array_filter([
            'tab' => 'movimientos',
            'mov_search' => $request->input('search'),
        ]));
    }
    

    
}
