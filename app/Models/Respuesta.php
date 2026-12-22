<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Respuesta extends Model
{
    use HasFactory;

    protected $fillable = [
        'pregunta_id',
        'falta_disciplinaria_id',
        'cuestionario_id',
        'respuesta',
    ];

    public function pregunta()
    {
        return $this->belongsTo(Pregunta::class);
    }

    public function faltaDisciplinaria()
    {
        return $this->belongsTo(FaltaDisciplinaria::class);
    }

    public function cuestionario()
    {
        return $this->belongsTo(Cuestionario::class);
    }
}