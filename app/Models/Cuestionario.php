<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cuestionario extends Model
{
    use HasFactory;

    protected $fillable = [
        'falta_disciplinaria_id',
        'titulo',
        'descripcion',
        'activo',
        'version',
        'estado',
        'cerrado_at',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'version' => 'integer',
        'cerrado_at' => 'datetime',
    ];

    public function faltaDisciplinaria()
    {
        return $this->belongsTo(FaltaDisciplinaria::class);
    }

    public function preguntas()
    {
        return $this->hasMany(Pregunta::class)->orderBy('orden');
    }

    public function respuestas()
    {
        return $this->hasManyThrough(Respuesta::class, Pregunta::class);
    }
}