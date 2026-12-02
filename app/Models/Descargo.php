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
        'responsable_cargo',
        'testigos' 
    ];



    protected $casts = [
        'respuestas' => 'array','testigos' => 'array'
    ];

    public function faltaDisciplinaria()
    {
        return $this->belongsTo(FaltaDisciplinaria::class);
    }
}