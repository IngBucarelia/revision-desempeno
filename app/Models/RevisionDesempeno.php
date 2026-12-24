<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RevisionDesempeno extends Model
{
    use HasFactory;

    public const ESTADO_GH = 'gh';
    public const ESTADO_JEFE = 'jefe';
    public const ESTADO_SST = 'sst';
    public const ESTADO_GERENCIA = 'gerencia';
    public const ESTADO_TERMINADO = 'terminado';

    public const ESTADOS = [
        self::ESTADO_GH,
        self::ESTADO_JEFE,
        self::ESTADO_SST,
        self::ESTADO_GERENCIA,
        self::ESTADO_TERMINADO,
    ];

    protected $fillable = [
        'fecha_solicitud',
        'cedula',
        'nombre_trabajador',
        'cargo',
        'fecha_ingreso',
        'prorrogas',
        'fecha_vencimiento',
        'asignado_gh',
        'faltas_disciplinarias',
        'llamados_atencion',
        'sanciones',
        'inasistencias',
        'suspenciones',
        'observaciones_gh',
        'gh_diligenciado_por',
        'gh_firma',
        'gh_fecha',
        'asignado_sst',
        'cumplimiento_sgsst',
        'habitos_comportamientos',
        'sst_diligenciado_por',
        'sst_firma',
        'sst_fecha',
        'jefe',
        'jefe_inmediato',
        'labor_actual',
        'labores_desempenadas',
        'jefe_diligenciado_por',
        'jefe_firma',
        'jefe_fecha',
        'calidad_labor',
        'cumplimiento',
        'productividad',
        'relaciones',
        'otras',
        'gh_cumple',
        'sst_cumple',
        'jefe_cumple',
        'asignado_gerencia',
        'fecha_gerencia',
        'gerencia_cumple',
        'mensaje_gerencia',
        'observaciones_gerencia',
        'autorizado_por',
        'firma_autorizado',
        'asignado_elavorado',
        'elaborado_por',
        'revisado_por',
        'aprobado_por',
        'fecha_aprobacion',
        'estado'
    ];

   public function elaborado()
    {
        return $this->belongsTo(\App\Models\Empleado::class, 'elaborado_por', 'id');
    }


    public function revisado()
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function aprobado() {
        return $this->belongsTo(Empleado::class, 'aprobado_por');
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'cedula', 'codigo');
    }

    public function otrosis()
    {
        return $this->hasMany(Otrosi::class, 'revision_desempeno_id');
    }

    public function otrosisActivos()
    {
        return $this->hasMany(Otrosi::class, 'revision_desempeno_id')
            ->where('activo', true)
            ->orderByDesc('id');
    }

    public function otroSiActivo(): ?Otrosi
    {
        if ($this->relationLoaded('otrosisActivos')) {
            return $this->otrosisActivos->first();
        }

        return $this->otrosisActivos()->first();
    }

    public function puedeGenerarOtrosi(): bool
    {
        return $this->etapaActual() === self::ESTADO_TERMINADO
            && $this->gerenciaCumpleNormalizado() === 'si';
    }

    /**
     * Convierte los estados históricos al flujo canónico:
     * gh -> jefe -> sst -> gerencia -> terminado.
     */
    public static function normalizarEstado(?string $estado): string
    {
        return match (mb_strtolower(trim((string) $estado))) {
            self::ESTADO_JEFE, 'diligenciado_gh' => self::ESTADO_JEFE,
            self::ESTADO_SST => self::ESTADO_SST,
            self::ESTADO_GERENCIA, 'diligenciado_sst' => self::ESTADO_GERENCIA,
            self::ESTADO_TERMINADO => self::ESTADO_TERMINADO,
            default => self::ESTADO_GH,
        };
    }

    /**
     * Unifica el resultado final de Gerencia en los valores canónicos
     * "si" / "no", conservando compatibilidad con "Si", "No" y el 3 histórico.
     */
    public static function normalizarGerenciaCumple($valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_bool($valor)) {
            return $valor ? 'si' : null;
        }

        return match (mb_strtolower(trim((string) $valor))) {
            'si', 'sí' => 'si',
            'no' => 'no',
            default => null,
        };
    }

    public function gerenciaCumpleNormalizado(): ?string
    {
        return self::normalizarGerenciaCumple($this->gerencia_cumple);
    }

    public function gerenciaCumpleEtiqueta(): string
    {
        return match ($this->gerenciaCumpleNormalizado()) {
            'si' => 'Sí cumple',
            'no' => 'No cumple',
            default => 'Pendiente',
        };
    }

    /**
     * Etapa global pendiente más temprana. Las áreas pueden diligenciarse en paralelo.
     */
    public function etapaActual(): string
    {
        if (
            self::normalizarEstado($this->estado) === self::ESTADO_TERMINADO
            || $this->gerenciaCumpleNormalizado() !== null
        ) {
            return self::ESTADO_TERMINADO;
        }

        if ($this->etapaPendiente(self::ESTADO_GH)) {
            return self::ESTADO_GH;
        }

        if ($this->etapaPendiente(self::ESTADO_JEFE)) {
            return self::ESTADO_JEFE;
        }

        if ($this->etapaPendiente(self::ESTADO_SST)) {
            return self::ESTADO_SST;
        }

        return self::ESTADO_GERENCIA;
    }

    public function etapaCompletada(string $etapa): bool
    {
        return match ($etapa) {
            self::ESTADO_GH => !empty($this->gh_fecha) || !empty($this->gh_firma),
            self::ESTADO_JEFE => !empty($this->jefe_fecha) || !empty($this->jefe_firma),
            self::ESTADO_SST => !empty($this->sst_fecha) || !empty($this->sst_firma),
            self::ESTADO_GERENCIA => $this->gerenciaCumpleNormalizado() !== null,
            default => false,
        };
    }

    public function etapaPendiente(string $etapa): bool
    {
        if (
            self::normalizarEstado($this->estado) === self::ESTADO_TERMINADO
            || $this->etapaCompletada(self::ESTADO_GERENCIA)
        ) {
            return false;
        }

        return match ($etapa) {
            self::ESTADO_GH => !$this->etapaCompletada($etapa),
            self::ESTADO_JEFE => !$this->etapaCompletada($etapa)
                || empty($this->asignado_sst),
            self::ESTADO_SST => !empty($this->asignado_sst)
                && !$this->etapaCompletada($etapa),
            self::ESTADO_GERENCIA => $this->etapaCompletada(self::ESTADO_GH)
                && $this->etapaCompletada(self::ESTADO_JEFE)
                && !empty($this->asignado_sst)
                && $this->etapaCompletada(self::ESTADO_SST),
            default => false,
        };
    }

    /**
     * @return array<int, string>
     */
    public function responsablesPendientes(): array
    {
        $responsables = [];

        if ($this->etapaPendiente(self::ESTADO_GH) && $this->asignado_gh) {
            $responsables[(int) $this->asignado_gh] = self::ESTADO_GH;
        }

        if ($this->etapaPendiente(self::ESTADO_JEFE) && $this->jefe) {
            $responsables[(int) $this->jefe] = self::ESTADO_JEFE;
        }

        if ($this->etapaPendiente(self::ESTADO_SST) && $this->asignado_sst) {
            $responsables[(int) $this->asignado_sst] = self::ESTADO_SST;
        }

        if ($this->etapaPendiente(self::ESTADO_GERENCIA) && $this->asignado_gerencia) {
            $responsables[(int) $this->asignado_gerencia] = self::ESTADO_GERENCIA;
        }

        return $responsables;
    }

    /**
     * Usuario responsable de la etapa actual (para recordatorios y bandeja).
     */
    public function responsableActual(): ?int
    {
        return match ($this->etapaActual()) {
            self::ESTADO_GH => $this->asignado_gh ? (int) $this->asignado_gh : null,
            self::ESTADO_JEFE => $this->jefe ? (int) $this->jefe : null,
            self::ESTADO_SST => $this->asignado_sst ? (int) $this->asignado_sst : null,
            self::ESTADO_GERENCIA => $this->asignado_gerencia ? (int) $this->asignado_gerencia : null,
            default => null,
        };
    }

    public function etapaEtiqueta(): string
    {
        return match ($this->etapaActual()) {
            self::ESTADO_GH => 'Gestión Humana',
            self::ESTADO_JEFE => 'Jefatura',
            self::ESTADO_SST => 'Seguridad y Salud en el Trabajo',
            self::ESTADO_GERENCIA => 'Gerencia',
            self::ESTADO_TERMINADO => 'Terminada',
            default => 'Sin estado',
        };
    }
}
