<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentoDisciplinario extends Model
{
    use HasFactory;

    protected $table = 'documentos_disciplinarios';

    protected $fillable = [
        'falta_disciplinaria_id',
        'usuario_id',
        'tipo',
        'version',
        'estado',
        'ruta',
        'nombre_original',
        'vigente',
        'fecha_generacion',
        'metadata',
    ];

    protected $casts = [
        'version' => 'integer',
        'vigente' => 'boolean',
        'fecha_generacion' => 'datetime',
        'metadata' => 'array',
    ];

    public function faltaDisciplinaria()
    {
        return $this->belongsTo(FaltaDisciplinaria::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoProceso::class, 'documento_disciplinario_id');
    }
}
