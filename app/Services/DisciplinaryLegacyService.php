<?php

namespace App\Services;

use App\Models\FaltaDisciplinaria;
use App\Models\MovimientoProceso;
use App\Models\User;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

class DisciplinaryLegacyService
{
    /**
     * @return array<string, mixed>
     */
    public function diagnose(FaltaDisciplinaria $process): array
    {
        $state = (int) $process->estado;
        $version = (int) ($process->workflow_version ?? DisciplinaryWorkflow::legacyVersion());
        $decision = $this->inferDecision($process);
        $issues = [];
        $proposedState = $state;
        $proposedResult = null;
        $canApply = true;

        if ($version === DisciplinaryWorkflow::version() && $version !== DisciplinaryWorkflow::legacyVersion()) {
            return [
                'is_legacy' => false,
                'can_apply' => false,
                'issues' => [],
                'proposed_state' => $state,
                'proposed_decision' => $process->decision_principal,
                'proposed_result' => $process->resultado_final,
                'description' => 'El registro ya pertenece al flujo nuevo.',
            ];
        }

        if ($state === 0) {
            $issues[] = 'El registro está desactivado; solo se actualizará su versión y datos de clasificación.';
        }

        if (in_array($state, [1, 2, 3], true)) {
            if ($decision !== null) {
                $issues[] = 'El registro contiene medidas de decisión antes de llegar a la etapa correspondiente.';
                $canApply = false;
            }
        } elseif ($state === 4) {
            if ($decision === null) {
                $issues[] = 'No se puede determinar una decisión principal única.';
                $canApply = false;
            } elseif (
                DisciplinaryWorkflow::closesImmediately($decision)
            ) {
                $proposedState = 6;
                $proposedResult = $decision;
                $issues[] = 'La medida seleccionada debe finalizar directamente sin etapa de apelación.';
            }
        } elseif ($state === 5) {
            if ($decision === null) {
                $issues[] = 'No se puede determinar la primera decisión de este registro.';
                $canApply = false;
            } elseif ((int) $process->apelo === 0) {
                $proposedState = 6;
                $proposedResult = $decision;
                $issues[] = 'El registro está en apelación, pero la bandera histórica indica que no se apeló.';
            }
        } elseif ($state === 6) {
            if ($decision === null) {
                $issues[] = 'El proceso está finalizado, pero no tiene una decisión principal identificable.';
                $canApply = false;
            } else {
                $proposedResult = $process->resultado_final ?: $decision;
            }
        }

        if ($state === 4 && (int) $process->suspencion === 5) {
            $issues[] = 'Se normalizará el valor histórico de suspensión 5 como cierre sin sanción.';
        }

        return [
            'is_legacy' => true,
            'can_apply' => $canApply,
            'issues' => $issues,
            'proposed_state' => $proposedState,
            'proposed_decision' => $decision,
            'proposed_result' => $proposedResult,
            'description' => $this->description($state, $proposedState, $decision, $proposedResult),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function normalize(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): FaltaDisciplinaria {
        Validator::make($data, [
            'confirmar' => ['accepted'],
        ])->validate();

        if (!DisciplinaryWorkflow::enabled()) {
            throw new LogicException('La normalización solo está disponible desde el flujo nuevo.');
        }

        if (!DisciplinaryWorkflow::roleCan((int) $actor->role_id, 'manage')) {
            throw new AuthorizationException('No tienes permiso para normalizar procesos históricos.');
        }

        if (
            !Schema::hasColumns('faltas_disciplinarias', [
                'workflow_version',
                'decision_principal',
                'resultado_final',
            ])
            || !Schema::hasColumns('movimientos_procesos', [
                'estado_anterior',
                'estado_nuevo',
                'comentarios',
            ])
        ) {
            throw new RuntimeException('Las migraciones de normalización disciplinaria no están aplicadas.');
        }

        return DB::transaction(function () use ($process, $actor): FaltaDisciplinaria {
            $locked = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());
            $diagnosis = $this->diagnose($locked);
            $previousState = (int) $locked->estado;

            if (!($diagnosis['can_apply'] ?? false) || !($diagnosis['is_legacy'] ?? false)) {
                throw ValidationException::withMessages([
                    'normalizacion' => 'Este registro no puede normalizarse automáticamente. Requiere revisión manual.',
                ]);
            }

            $locked->workflow_version = DisciplinaryWorkflow::version();

            if (!empty($diagnosis['proposed_decision'])) {
                $locked->decision_principal = $diagnosis['proposed_decision'];
            }

            if (!empty($diagnosis['proposed_result'])) {
                $locked->resultado_final = $diagnosis['proposed_result'];
            }

            $locked->estado = (int) $diagnosis['proposed_state'];
            $locked->save();

            $movement = new MovimientoProceso();
            $movement->proceso_id = $locked->getKey();
            $movement->usuario_id = $actor->getKey();
            $movement->codigo_proceso = $locked->codigo ?? (string) $locked->getKey();
            $movement->accion = 'Normalización de proceso histórico';
            $movement->fecha_hora = now();
            $movement->estado_anterior = $previousState;
            $movement->estado_nuevo = (int) $locked->estado;
            $movement->comentarios = 'Normalización confirmada por usuario autorizado.';
            $movement->save();

            return $locked->refresh();
        });
    }

    private function inferDecision(FaltaDisciplinaria $process): ?string
    {
        if (!empty($process->decision_principal)) {
            return in_array(
                $process->decision_principal,
                DisciplinaryWorkflow::decisionKeys(),
                true
            )
                ? $process->decision_principal
                : null;
        }

        $decisions = [];

        if ((int) $process->sancion === 1) {
            $decisions[] = 'sanction';
        }

        if ((int) $process->suspencion === 1) {
            $decisions[] = 'suspension';
        }

        if ((int) $process->suspencion === 5) {
            $decisions[] = 'close_without_sanction';
        }

        if ((int) $process->terminacion_contrato === 1) {
            $decisions[] = 'contract_termination';
        }

        if ((int) $process->llamado_atencion === 1 && $decisions === []) {
            $decisions[] = 'attention_call';
        }

        $decisions = array_values(array_unique($decisions));

        return count($decisions) === 1 ? $decisions[0] : null;
    }

    private function description(
        int $currentState,
        int $proposedState,
        ?string $decision,
        ?string $result
    ): string {
        $parts = ["Cambiará la versión del registro de histórico a flujo nuevo."];

        if ($currentState !== $proposedState) {
            $parts[] = "El estado pasará de {$currentState} a {$proposedState}.";
        }

        if ($decision !== null) {
            $parts[] = 'Se conservará la decisión principal: '
                . DisciplinaryWorkflow::decisionLabel($decision)
                . '.';
        }

        if ($result !== null) {
            $parts[] = 'Se registrará el resultado final: '
                . DisciplinaryWorkflow::decisionLabel($result)
                . '.';
        }

        return implode(' ', $parts);
    }
}
