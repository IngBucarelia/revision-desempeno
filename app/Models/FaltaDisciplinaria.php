<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FaltaDisciplinaria extends Model
{
    use HasFactory;
    protected $table = 'faltas_disciplinarias';
    protected $fillable = [
        'codigo',
        'numero_documento_trabajador',
        'nombre_trabajador',
        'tipo_falta',
        'estado',
        'fecha_reporte',
        'hora_reporte',
        'fecha_falta',
        'hora_falta',
        'clase_falta',
        'labor',
        'cantidad',
        'descripcion_falta',
        'nombre_testigo',
        'cargo_testigo',
        'evidencias_adicionales',
        'comentarios_adicionales',
        'formulacion_cargos',
        'comentarios_descargos',
        'comentarios_gestion_humana',
        'compromiso',
        'descargo',
        'fecha_citacion',
        'hora_citacion',
        'lugar_citacion',
        'medio_notificacion_citacion',
        'fecha_envio_aviso',
        'apelo',
        'comentario_apelacion',
        'respondio_apelacion',
        'respuesta_apelacion',
        'llamado_atencion',
        'sancion',
        'suspencion',
        'terminacion_contrato',
        'usuario_id',
        'pdf_evidencia',
        'pdf_descargo',
        'firma_empleado',
        'workflow_version',
        'decision_principal',
        'resultado_final',
        'motivo_cierre',
        'motivo_omision_descargos',
        'fecha_primera_decision',
        'fecha_notificacion_decision',
        'fecha_limite_apelacion',
        'fecha_apelacion',
        'fecha_respuesta_apelacion',
        'fecha_decision_final',
        'fecha_notificacion_final',
    ];

    protected $casts = [
        'workflow_version' => 'integer',
        'fecha_primera_decision' => 'datetime',
        'fecha_notificacion_decision' => 'datetime',
        'fecha_limite_apelacion' => 'date',
        'fecha_apelacion' => 'datetime',
        'fecha_respuesta_apelacion' => 'datetime',
        'fecha_decision_final' => 'datetime',
        'fecha_notificacion_final' => 'datetime',
        'formulacion_cargos' => 'array',
    ];

    public function descargoDetalles()
    {
        return $this->hasOne(Descargo::class, 'falta_disciplinaria_id');
    }

    public function cuestionarios()
    {
        return $this->hasMany(Cuestionario::class);
    }

    public function respuestas()
    {
        return $this->hasMany(Respuesta::class);
    }

    public function documentos()
    {
        return $this->hasMany(DocumentoDisciplinario::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoProceso::class, 'proceso_id');
    }
}


