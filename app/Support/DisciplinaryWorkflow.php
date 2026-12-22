<?php

namespace App\Support;

use InvalidArgumentException;
use Illuminate\Support\Facades\Schema;
use UnexpectedValueException;

final class DisciplinaryWorkflow
{
    public static function enabled(): bool
    {
        return (bool) config('disciplinary_workflow.enabled', true);
    }

    public static function databaseReady(): bool
    {
        $requirements = [
            'faltas_disciplinarias' => [
                'workflow_version',
                'formulacion_cargos',
                'decision_principal',
                'resultado_final',
                'motivo_cierre',
                'motivo_omision_descargos',
                'fecha_citacion',
                'hora_citacion',
                'lugar_citacion',
                'medio_notificacion_citacion',
                'fecha_envio_aviso',
                'fecha_primera_decision',
                'fecha_limite_apelacion',
                'fecha_apelacion',
                'fecha_respuesta_apelacion',
                'fecha_decision_final',
            ],
            'documentos_disciplinarios' => [
                'tipo',
                'version',
                'estado',
                'ruta',
                'vigente',
                'metadata',
            ],
            'cuestionarios' => [
                'version',
                'estado',
                'cerrado_at',
            ],
            'respuestas' => [
                'cuestionario_id',
                'pregunta_id',
                'falta_disciplinaria_id',
                'respuesta',
            ],
            'descargos' => [
                'preguntas_snapshot',
                'datos_acta',
                'version',
                'estado',
                'fecha_finalizacion',
                'documento_disciplinario_id',
            ],
            'movimientos_procesos' => [
                'codigo_proceso',
                'estado_anterior',
                'estado_nuevo',
                'comentarios',
                'documento_disciplinario_id',
            ],
        ];

        foreach ($requirements as $table => $columns) {
            if (!Schema::hasTable($table) || !Schema::hasColumns($table, $columns)) {
                return false;
            }
        }

        return true;
    }

    public static function version(): int
    {
        $versions = self::arrayValue('versions');
        $key = self::enabled() ? 'current' : 'legacy';

        if (!isset($versions[$key]) || !is_int($versions[$key])) {
            throw new UnexpectedValueException("La versión {$key} no está configurada correctamente.");
        }

        return $versions[$key];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function states(): array
    {
        return self::arrayValue('states');
    }

    /**
     * @return array<int, string>
     */
    public static function stateLabels(): array
    {
        $labels = [];

        foreach (self::states() as $state => $definition) {
            $labels[(int) $state] = self::stringDefinitionValue($definition, 'label', "states.{$state}");
        }

        return $labels;
    }

    /**
     * @return array<int, string>
     */
    public static function stateBadgeClasses(): array
    {
        $classes = [];

        foreach (self::states() as $state => $definition) {
            $classes[(int) $state] = self::stringDefinitionValue($definition, 'badge_class', "states.{$state}");
        }

        return $classes;
    }

    /**
     * @return array<int, int>
     */
    public static function nextStates(int $state): array
    {
        $transitions = self::arrayValue('transitions');

        if (!array_key_exists($state, $transitions) || !is_array($transitions[$state])) {
            throw new InvalidArgumentException("El estado disciplinario {$state} no tiene transiciones configuradas.");
        }

        return array_map('intval', $transitions[$state]);
    }

    public static function canTransition(int $from, int $to): bool
    {
        return in_array($to, self::nextStates($from), true);
    }

    public static function closesImmediately(string $decision): bool
    {
        return self::booleanDecisionValue($decision, 'terminal');
    }

    public static function isAppealable(string $decision): bool
    {
        return self::booleanDecisionValue($decision, 'appealable');
    }

    /**
     * @return array<int, string>
     */
    public static function decisionKeys(): array
    {
        return array_keys(self::arrayValue('decisions'));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function decisionDefinitions(): array
    {
        return self::arrayValue('decisions');
    }

    public static function decisionLabel(string $decision): string
    {
        return self::stringDefinitionValue(
            self::decisionDefinition($decision),
            'label',
            "decisions.{$decision}"
        );
    }

    /**
     * @return array<int, string>
     */
    public static function appealResolutionKeys(): array
    {
        return array_keys(self::arrayValue('appeal_resolutions'));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function appealResolutionDefinitions(): array
    {
        return self::arrayValue('appeal_resolutions');
    }

    /**
     * @return array<string, mixed>
     */
    public static function appealResolution(string $resolution): array
    {
        $resolutions = self::arrayValue('appeal_resolutions');

        if (!isset($resolutions[$resolution]) || !is_array($resolutions[$resolution])) {
            throw new InvalidArgumentException("La resolución de apelación {$resolution} no está configurada.");
        }

        return $resolutions[$resolution];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function documentTypes(): array
    {
        return self::arrayValue('document_types');
    }

    /**
     * @return array<int, string>
     */
    public static function documentTypeKeys(): array
    {
        return array_keys(self::documentTypes());
    }

    /**
     * @return array<string, string>
     */
    public static function documentType(string $type): array
    {
        $types = self::documentTypes();

        if (!isset($types[$type]) || !is_array($types[$type])) {
            throw new InvalidArgumentException("El tipo documental {$type} no está configurado.");
        }

        return $types[$type];
    }

    /**
     * @return array<string, mixed>
     */
    public static function documentConfiguration(): array
    {
        return self::arrayValue('documents');
    }

    public static function citationTemplateRevision(): int
    {
        $revision = config('disciplinary_workflow.citation_template_revision');

        if (!is_int($revision) || $revision < 1) {
            throw new UnexpectedValueException('La revisión del formato de citación no es válida.');
        }

        return $revision;
    }

    /**
     * @param array<string, mixed>|null $metadata
     */
    public static function usesCurrentCitationTemplate(?array $metadata): bool
    {
        return (int) ($metadata['citation_template_revision'] ?? 0)
            >= self::citationTemplateRevision();
    }

    public static function roleCan(?int $roleId, string $permission): bool
    {
        if ($roleId === null || $roleId <= 0) {
            return false;
        }

        $permissions = self::arrayValue('permissions');

        if (!array_key_exists($permission, $permissions) || !is_array($permissions[$permission])) {
            throw new InvalidArgumentException("El permiso disciplinario {$permission} no está configurado.");
        }

        return in_array($roleId, array_map('intval', $permissions[$permission]), true);
    }

    public static function appealBusinessDays(): int
    {
        $appeal = self::arrayValue('appeal');

        if (!isset($appeal['business_days']) || !is_int($appeal['business_days'])) {
            throw new UnexpectedValueException('El plazo de apelación no está configurado correctamente.');
        }

        return $appeal['business_days'];
    }

    public static function legacyVersion(): int
    {
        $legacy = self::arrayValue('legacy');

        if (!isset($legacy['version']) || !is_int($legacy['version'])) {
            throw new UnexpectedValueException('La versión del flujo histórico no está configurada correctamente.');
        }

        return $legacy['version'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function decisionDefinition(string $decision): array
    {
        $decisions = self::arrayValue('decisions');

        if (!isset($decisions[$decision]) || !is_array($decisions[$decision])) {
            throw new InvalidArgumentException("La decisión disciplinaria {$decision} no está configurada.");
        }

        return $decisions[$decision];
    }

    private static function booleanDecisionValue(string $decision, string $key): bool
    {
        $definition = self::decisionDefinition($decision);

        if (!array_key_exists($key, $definition) || !is_bool($definition[$key])) {
            throw new UnexpectedValueException("La propiedad {$key} de la decisión {$decision} no es válida.");
        }

        return $definition[$key];
    }

    /**
     * @param array<string, mixed> $definition
     */
    private static function stringDefinitionValue(array $definition, string $key, string $context): string
    {
        if (!isset($definition[$key]) || !is_string($definition[$key]) || $definition[$key] === '') {
            throw new UnexpectedValueException("La propiedad {$key} no está configurada en {$context}.");
        }

        return $definition[$key];
    }

    /**
     * @return array<mixed>
     */
    private static function arrayValue(string $key): array
    {
        $value = config("disciplinary_workflow.{$key}");

        if (!is_array($value)) {
            throw new UnexpectedValueException("La configuración disciplinary_workflow.{$key} no es válida.");
        }

        return $value;
    }
}
