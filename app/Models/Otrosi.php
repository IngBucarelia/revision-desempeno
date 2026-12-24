<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Otrosi extends Model
{
    protected $fillable = [
        'empleado_id',
        'revision_desempeno_id',
        'codigo_trabajador',
        'fecha_renovacion',
        'periodo',
        'numero_prorrogas',
        'activo',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function revisionDesempeno()
    {
        return $this->belongsTo(RevisionDesempeno::class, 'revision_desempeno_id');
    }

    public function fechaTerminacionCalculada(): ?Carbon
    {
        if (empty($this->fecha_renovacion)) {
            return null;
        }

        try {
            $fecha = Carbon::parse($this->fecha_renovacion);
        } catch (\Throwable) {
            return null;
        }

        $periodo = mb_strtolower(trim((string) $this->periodo));
        $cantidad = null;

        if (preg_match('/\((\d+)\)/u', $periodo, $matches)) {
            $cantidad = (int) $matches[1];
        } elseif (preg_match('/\b(\d+)\b/u', $periodo, $matches)) {
            $cantidad = (int) $matches[1];
        } else {
            $numeros = [
                'un' => 1,
                'uno' => 1,
                'una' => 1,
                'dos' => 2,
                'tres' => 3,
                'cuatro' => 4,
                'cinco' => 5,
                'seis' => 6,
                'siete' => 7,
                'ocho' => 8,
                'nueve' => 9,
                'diez' => 10,
                'once' => 11,
                'doce' => 12,
            ];

            foreach ($numeros as $numero => $valor) {
                if (preg_match('/\b' . preg_quote($numero, '/') . '\b/u', $periodo)) {
                    $cantidad = $valor;
                    break;
                }
            }
        }

        if (! $cantidad || $cantidad < 1) {
            return $fecha;
        }

        if (preg_match('/\b(?:años?|anos?)\b/u', $periodo)) {
            return $fecha->copy()->addYears($cantidad);
        }

        if (preg_match('/\bmes(?:es)?\b/u', $periodo)) {
            return $fecha->copy()->addMonthsNoOverflow($cantidad);
        }

        if (preg_match('/\bd[ií]as?\b/u', $periodo)) {
            return $fecha->copy()->addDays($cantidad);
        }

        return $fecha;
    }
}

