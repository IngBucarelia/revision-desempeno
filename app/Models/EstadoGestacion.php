<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EstadoGestacion extends Model
{
    use HasFactory;

    // Definimos el nombre exacto de la tabla creada en la migración
    protected $table = 'estados_gestacion';

    /**
     * Atributos que se pueden asignar masivamente.
     * Estos campos coinciden con la estructura de tu Excel.
     */
    protected $fillable = [
        'cedula',             // Cédula/Código del Empleado (clave para asociar)
        'nombre_trabajador',   // Nombre del empleado
        'nombre_esposa',       // Nombre de la beneficiaria gestante
        'fecha_documento',     // Fecha del soporte médico entregado
        'estado',              // Por defecto 'GESTACIÓN'
        'caso',                // 'EN PROCESO', 'NACIO', etc.
        'fecha_nacimiento',    // Fecha real de nacimiento (cuando ocurra)
        'activo',              // Para inhabilitar el registro (true/false)
        'usuario_id'           // ID del usuario que realiza el registro (auditoría)
    ];

    /**
     * Opcional: Relación con el usuario que registró
     */
    public function creador()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Si tienes un modelo de Empleado, podrías relacionarlo así:
     * (Asumiendo que la llave primaria de Empleado es 'cedula')
     */
    /*
    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'cedula', 'cedula');
    }
    */
}