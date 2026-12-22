<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MovimientoProceso extends Model {

    use HasFactory;

    protected $table = 'movimientos_procesos';

    protected $fillable = [
        'proceso_id',
        'usuario_id',
        'codigo_proceso',
        'accion',
        'fecha_hora',
    ];

    protected $casts = [
        'fecha_hora' => 'datetime',
    ];

    public function proceso() {
        return $this->belongsTo(FaltaDisciplinaria::class, 'proceso_id');
    }

    public function usuario() {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function documento() {
        return $this->belongsTo(DocumentoDisciplinario::class, 'documento_disciplinario_id');
    }
}
