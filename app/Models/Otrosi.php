<?php

namespace App\Models;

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
}

