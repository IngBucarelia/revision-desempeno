<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Descargo extends Model
{
    use HasFactory;

    protected $fillable = [
        'falta_disciplinaria_id',
        'direccion_trabajador',
        'telefono_trabajador',
        'labor',
        'comentarios',
        'firma_implicado',
        'firma_responsable',
        'respuestas',
        'preguntas_snapshot',
        'responsable_cargo',
        'testigos',
        'datos_acta',
        'version',
        'estado',
        'fecha_finalizacion',
        'documento_disciplinario_id',
    ];

    protected $casts = [
        'respuestas' => 'array',
        'preguntas_snapshot' => 'array',
        'testigos' => 'array',
        'datos_acta' => 'array',
        'version' => 'integer',
        'fecha_finalizacion' => 'datetime',
    ];

    public function faltaDisciplinaria()
    {
        return $this->belongsTo(FaltaDisciplinaria::class);
    }

    public function documento()
    {
        return $this->belongsTo(DocumentoDisciplinario::class, 'documento_disciplinario_id');
    }
}