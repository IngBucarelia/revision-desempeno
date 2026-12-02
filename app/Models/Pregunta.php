<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pregunta extends Model
{
    use HasFactory;

    protected $fillable = [
        'cuestionario_id',
        'pregunta',
        'tipo',
        'opciones',
        'requerida',
        'orden'
    ];

    protected $casts = [
        'opciones' => 'array',
        'requerida' => 'boolean'
    ];

    public function cuestionario()
    {
        return $this->belongsTo(Cuestionario::class);
    }

    public function respuestas()
    {
        return $this->hasMany(Respuesta::class);
    }

    public function respuestaPorFalta($faltaId)
    {
        return $this->respuestas()->where('falta_disciplinaria_id', $faltaId)->first();
    }
}