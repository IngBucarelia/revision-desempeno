<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Empleado extends Model
{
    use HasFactory;

    protected $table = 'empleados';

    protected $fillable = [
        'codigo',
        'nombre',
        'fecha_ingreso',
        'labor',
        'rol',
        'periodo_prueba',
        'numero_contrato',
        'correo',
        'telefono',
        'estado_civil',
        'fecha_terminacion',
        'fecha_terminacion_manual',
        'id_jefe'
    ];


    public function detalle()
    {
        return $this->hasOne(DetalleEmpleado::class, 'empleado_id');
    }

    public function otrosisActivos()
    {
        return $this->hasMany(Otrosi::class)
            ->where('activo', true)
            ->orderByDesc('fecha_renovacion')
            ->orderByDesc('id');
    }

    public function fechaTerminacionVigente(): ?Carbon
    {
        if (! empty($this->fecha_terminacion_manual)) {
            return Carbon::parse($this->fecha_terminacion_manual);
        }

        $fechaBase = null;

        if (! empty($this->fecha_terminacion)) {
            try {
                $fechaBase = Carbon::parse($this->fecha_terminacion);
            } catch (\Throwable) {
            }
        }

        $otrosi = $this->relationLoaded('otrosisActivos')
            ? $this->otrosisActivos->first()
            : $this->otrosisActivos()->first();
        $fechaOtrosi = $otrosi?->fechaTerminacionCalculada();

        if ($fechaOtrosi === null) {
            return $fechaBase;
        }

        if ($fechaBase === null || $fechaOtrosi->greaterThan($fechaBase)) {
            return $fechaOtrosi;
        }

        return $fechaBase;
    }

    public function getRouteKeyName()
    {
        return 'codigo';
    }

}
