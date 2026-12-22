<?php

namespace App\Services;

use App\Models\Cuestionario;
use App\Models\Descargo;
use App\Models\DocumentoDisciplinario;
use App\Models\FaltaDisciplinaria;
use App\Models\MovimientoProceso;
use App\Models\Pregunta;
use App\Models\Respuesta;
use App\Models\User;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

class DisciplinaryHearingService
{
    private const HEARING_COLUMNS = [
        'falta_disciplinaria_id',
        'direccion_trabajador',
        'telefono_trabajador',
        'labor',
        'comentarios',
        'firma_implicado',
        'firma_responsable',
        'responsable_cargo',
        'respuestas',
        'testigos',
        'preguntas_snapshot',
        'datos_acta',
        'version',
        'estado',
        'fecha_finalizacion',
        'documento_disciplinario_id',
    ];

    public function __construct(
        private readonly DisciplinaryWorkflowService $workflow,
        private readonly DisciplinaryQuestionnaireService $questionnaires
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function saveDraft(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): Descargo {
        $this->ensureEnabledAndReady($actor);
        $validated = $this->validateData($data, false);
        $questionnaire = $this->readyQuestionnaire($process, $actor);
        $snapshot = $this->normalizeQuestions(
            $questionnaire,
            $validated['preguntas']
        );

        return DB::transaction(function () use (
            $process,
            $actor,
            $questionnaire,
            $validated,
            $snapshot
        ): Descargo {
            $lockedProcess = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());

            $this->ensureStateAllowsDraft($lockedProcess);

            if (!empty($validated['comentarios_gestion_humana'])) {
                $lockedProcess->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
                $lockedProcess->save();
            }

            $discharge = $this->persistDischarge(
                $lockedProcess,
                $validated,
                $snapshot,
                'borrador'
            );
            $this->persistAnswers(
                $lockedProcess,
                $questionnaire,
                $snapshot
            );

            return $discharge;
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array{process: FaltaDisciplinaria, discharge: Descargo}
     */
    public function finalize(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): array {
        $this->ensureEnabledAndReady($actor);
        $validated = $this->validateData($data, true);
        $questionnaire = $this->readyQuestionnaire($process, $actor);
        $snapshot = $this->normalizeQuestions(
            $questionnaire,
            $validated['preguntas']
        );
        $dischargeId = null;

        $updatedProcess = DB::transaction(function () use (
            $process,
            $actor,
            $questionnaire,
            $validated,
            $snapshot,
            &$dischargeId
        ): FaltaDisciplinaria {
            $lockedProcess = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());
            $this->ensureStateAllowsDraft($lockedProcess);

            $discharge = $this->persistDischarge(
                $lockedProcess,
                $validated,
                $snapshot,
                'borrador'
            );
            $dischargeId = $discharge->getKey();
            $this->persistAnswers(
                $lockedProcess,
                $questionnaire,
                $snapshot
            );

            return $this->workflow->recordDisciplinaryResponse(
                $lockedProcess,
                $actor,
                [
                    'comentarios_descargos' => $validated['comentarios'],
                    'comentarios_gestion_humana' => $validated['comentarios_gestion_humana'] ?? null,
                ],
                function () use ($discharge): void {
                    $lockedDischarge = Descargo::query()
                        ->lockForUpdate()
                        ->findOrFail($discharge->getKey());
                    $lockedDischarge->estado = 'finalizado';
                    $lockedDischarge->fecha_finalizacion = now();
                    $lockedDischarge->save();
                }
            );
        });

        return [
            'process' => $updatedProcess,
            'discharge' => Descargo::query()->findOrFail($dischargeId),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateFinalized(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): Descargo {
        $this->ensureEnabledAndReady($actor);

        if (!DisciplinaryWorkflow::roleCan((int) $actor->role_id, 'deactivate')) {
            throw new AuthorizationException('Solo un administrador puede editar un acta finalizada.');
        }

        $validated = $this->validateData($data, true);
        $questionnaire = $this->questionnaires->latestClosed($process);

        if ($questionnaire === null) {
            throw ValidationException::withMessages([
                'cuestionario' => 'No existe un listado de preguntas listo para actualizar el acta.',
            ]);
        }

        $snapshot = $this->normalizeQuestions(
            $questionnaire,
            $validated['preguntas']
        );

        return DB::transaction(function () use (
            $process,
            $actor,
            $questionnaire,
            $validated,
            $snapshot
        ): Descargo {
            $lockedProcess = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());

            if ((int) $lockedProcess->estado !== 3) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo puedes editar el acta finalizada antes de registrar la primera decisión.',
                ]);
            }

            $discharge = $this->persistDischarge(
                $lockedProcess,
                $validated,
                $snapshot,
                'finalizado',
                true
            );
            $this->persistAnswers(
                $lockedProcess,
                $questionnaire,
                $snapshot
            );

            $lockedProcess->comentarios_descargos = $validated['comentarios'];
            $lockedProcess->descargo = 1;

            if (!empty($validated['comentarios_gestion_humana'])) {
                $lockedProcess->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
            }

            $lockedProcess->save();
            $movement = new MovimientoProceso();
            $movement->proceso_id = $lockedProcess->getKey();
            $movement->usuario_id = $actor->getKey();
            $movement->codigo_proceso = $lockedProcess->codigo ?? (string) $lockedProcess->getKey();
            $movement->accion = 'Acta de descargos actualizada';
            $movement->fecha_hora = now();
            $movement->estado_anterior = 3;
            $movement->estado_nuevo = 3;
            $movement->comentarios = 'Se actualizó el acta y su documento vigente sin crear una versión nueva.';
            $movement->save();

            return $discharge->refresh();
        });
    }

    public function attachDocument(
        FaltaDisciplinaria $process,
        User $actor,
        Descargo $discharge,
        DocumentoDisciplinario $document
    ): void {
        $this->ensureEnabledAndReady($actor);

        if (
            (int) $discharge->falta_disciplinaria_id !== (int) $process->getKey()
            || (int) $document->falta_disciplinaria_id !== (int) $process->getKey()
        ) {
            throw ValidationException::withMessages([
                'documento' => 'El acta y el documento no pertenecen al mismo proceso.',
            ]);
        }

        DB::transaction(function () use ($discharge, $document): void {
            $lockedDischarge = Descargo::query()
                ->lockForUpdate()
                ->findOrFail($discharge->getKey());

            $lockedDischarge->documento_disciplinario_id = $document->getKey();
            $lockedDischarge->save();
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function validateData(array $data, bool $finalizing): array
    {
        $validated = Validator::make($data, [
            'numero_acta' => ['nullable', 'string', 'max:100'],
            'fecha_diligencia' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => [$finalizing ? 'required' : 'nullable', 'date_format:H:i'],
            'lugar_diligencia' => ['required', 'string', 'max:255'],
            'objeto_diligencia' => ['nullable', 'string', 'max:1000'],
            'secretario_acta' => ['nullable', 'string', 'max:255'],
            'acompanamiento' => ['required', 'string', 'max:255'],
            'acompanante_nombre' => ['nullable', 'string', 'max:255'],
            'acompanante_cargo' => ['nullable', 'string', 'max:255'],
            'identificador_respuesta' => ['required', 'string', 'max:50'],
            'direccion_trabajador' => [$finalizing ? 'required' : 'nullable', 'string', 'max:255'],
            'telefono_trabajador' => [$finalizing ? 'required' : 'nullable', 'string', 'max:20'],
            'labor' => ['required', 'string', 'max:255'],
            'comentarios' => [$finalizing ? 'required' : 'nullable', 'string', 'max:5000'],
            'observaciones_asistentes' => ['nullable', 'string', 'max:5000'],
            'comentarios_gestion_humana' => ['nullable', 'string', 'max:3000'],
            'firma_implicado' => ['required', 'string', 'max:255'],
            'firma_responsable' => [$finalizing ? 'required' : 'nullable', 'string', 'max:255'],
            'responsable_cargo' => ['nullable', 'string', 'max:255'],
            'testigos' => ['nullable', 'array'],
            'testigos.*.nombre' => ['nullable', 'string', 'max:255'],
            'testigos.*.cargo' => ['nullable', 'string', 'max:255'],
            'preguntas' => ['required', 'array', 'min:1'],
            'preguntas.*.pregunta_id' => ['nullable', 'integer'],
            'preguntas.*.clave' => ['nullable', 'string', 'max:100'],
            'preguntas.*.texto' => ['required', 'string', 'max:5000'],
            'preguntas.*.respuesta' => [$finalizing ? 'required' : 'nullable', 'string', 'max:10000'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'date' => 'El campo :attribute debe contener una fecha válida.',
            'date_format' => 'El campo :attribute no tiene el formato válido.',
            'array' => 'El campo :attribute no tiene un formato válido.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'min.array' => 'Debe existir al menos una pregunta en el acta.',
            'max.string' => 'El campo :attribute supera el máximo permitido.',
            'hora_fin.required' => 'La hora de cierre es obligatoria.',
            'direccion_trabajador.required' => 'La dirección del trabajador es obligatoria.',
            'telefono_trabajador.required' => 'El teléfono del trabajador es obligatorio.',
            'comentarios.required' => 'Los comentarios finales son obligatorios.',
            'firma_responsable.required' => 'El responsable de Gestión Humana es obligatorio.',
            'preguntas.*.respuesta.required' => 'La respuesta de la pregunta es obligatoria.',
            'preguntas.*.texto.required' => 'El texto de la pregunta es obligatorio.',
        ], [
            'numero_acta' => 'número del acta',
            'fecha_diligencia' => 'fecha de la diligencia',
            'hora_inicio' => 'hora de inicio',
            'hora_fin' => 'hora de cierre',
            'lugar_diligencia' => 'lugar de la diligencia',
            'objeto_diligencia' => 'objeto',
            'secretario_acta' => 'secretaría del acta',
            'acompanamiento' => 'acompañamiento',
            'acompanante_nombre' => 'nombre de quien acompaña',
            'acompanante_cargo' => 'cargo de quien acompaña',
            'identificador_respuesta' => 'identificador de las respuestas',
            'direccion_trabajador' => 'dirección del trabajador',
            'telefono_trabajador' => 'teléfono del trabajador',
            'labor' => 'labor',
            'comentarios' => 'comentarios finales',
            'observaciones_asistentes' => 'observaciones de los asistentes',
            'comentarios_gestion_humana' => 'notas internas de Gestión Humana',
            'firma_implicado' => 'nombre del trabajador',
            'firma_responsable' => 'responsable de Gestión Humana',
            'responsable_cargo' => 'cargo del responsable',
            'testigos' => 'asistentes y testigos',
            'preguntas' => 'preguntas',
            'preguntas.*.respuesta' => 'respuesta de la pregunta',
            'preguntas.*.texto' => 'texto de la pregunta',
        ])->validate();

        if (
            !in_array(
                $validated['acompanamiento'],
                ['Sin acompañante', 'Compañero de trabajo', 'Organización sindical', 'Otro'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'acompanamiento' => 'Selecciona una opción válida de acompañamiento.',
            ]);
        }

        if (
            $validated['acompanamiento'] !== 'Sin acompañante'
            && trim((string) ($validated['acompanante_nombre'] ?? '')) === ''
            && $finalizing
        ) {
            throw ValidationException::withMessages([
                'acompanante_nombre' => 'Registra el nombre de la persona que acompaña al trabajador.',
            ]);
        }

        if ($finalizing) {
            foreach ($validated['preguntas'] as $index => $question) {
                if (trim((string) ($question['respuesta'] ?? '')) === '') {
                    throw ValidationException::withMessages([
                        "preguntas.{$index}.respuesta" => 'Registra la respuesta antes de finalizar el acta.',
                    ]);
                }
            }
        }

        return $validated;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $snapshot
     */
    private function persistDischarge(
        FaltaDisciplinaria $process,
        array $data,
        array $snapshot,
        string $state,
        bool $allowFinalized = false
    ): Descargo {
        $discharge = Descargo::query()->firstOrNew([
            'falta_disciplinaria_id' => $process->getKey(),
        ]);

        if (
            !$allowFinalized
            && $discharge->exists
            && $discharge->estado === 'finalizado'
        ) {
            throw ValidationException::withMessages([
                'acta' => 'El acta de descargos ya fue finalizada.',
            ]);
        }

        $responses = [];

        foreach ($snapshot as $item) {
            $key = $item['pregunta_id']
                ? (string) $item['pregunta_id']
                : (string) $item['clave'];
            $responses[$key] = (string) ($item['respuesta'] ?? '');
        }

        $discharge->fill([
            'falta_disciplinaria_id' => $process->getKey(),
            'direccion_trabajador' => $this->nullableText($data['direccion_trabajador'] ?? null),
            'telefono_trabajador' => $this->nullableText($data['telefono_trabajador'] ?? null),
            'labor' => trim((string) $data['labor']),
            'comentarios' => $this->nullableText($data['comentarios'] ?? null),
            'firma_implicado' => trim((string) $data['firma_implicado']),
            'firma_responsable' => $this->nullableText($data['firma_responsable'] ?? null),
            'responsable_cargo' => $this->nullableText($data['responsable_cargo'] ?? null),
            'testigos' => $this->cleanWitnesses($data['testigos'] ?? []),
            'preguntas_snapshot' => $snapshot,
            'respuestas' => $responses,
            'datos_acta' => [
                'numero' => trim((string) ($data['numero_acta'] ?? ''))
                    ?: "ACTA-{$process->codigo}",
                'fecha_diligencia' => $data['fecha_diligencia'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'] ?? null,
                'lugar' => trim((string) $data['lugar_diligencia']),
                'objeto' => trim((string) ($data['objeto_diligencia'] ?? '')),
                'secretario' => $this->nullableText($data['secretario_acta'] ?? null),
                'acompanamiento' => $data['acompanamiento'],
                'acompanante_nombre' => $this->nullableText($data['acompanante_nombre'] ?? null),
                'acompanante_cargo' => $this->nullableText($data['acompanante_cargo'] ?? null),
                'identificador_respuesta' => trim((string) $data['identificador_respuesta']),
                'observaciones_asistentes' => $this->nullableText(
                    $data['observaciones_asistentes'] ?? null
                ),
            ],
            'version' => $discharge->exists ? (int) ($discharge->version ?: 1) : 1,
            'estado' => $state,
        ]);
        $discharge->save();

        return $discharge;
    }

    /**
     * @param array<int, array<string, mixed>> $snapshot
     */
    private function persistAnswers(
        FaltaDisciplinaria $process,
        Cuestionario $questionnaire,
        array $snapshot
    ): void {
        foreach ($snapshot as $item) {
            if (empty($item['pregunta_id'])) {
                continue;
            }

            Respuesta::query()->updateOrCreate(
                [
                    'pregunta_id' => (int) $item['pregunta_id'],
                    'falta_disciplinaria_id' => $process->getKey(),
                ],
                [
                    'cuestionario_id' => $questionnaire->getKey(),
                    'respuesta' => (string) ($item['respuesta'] ?? ''),
                ]
            );
        }
    }

    /**
     * @param array<int, array<string, mixed>> $submitted
     * @return array<int, array<string, mixed>>
     */
    private function normalizeQuestions(Cuestionario $questionnaire, array $submitted): array
    {
        $baseQuestions = Pregunta::query()
            ->where('cuestionario_id', $questionnaire->getKey())
            ->orderBy('orden')
            ->get()
            ->keyBy('id');
        $seenPreparedQuestions = [];
        $seenKeys = [];
        $snapshot = [];

        foreach ($submitted as $index => $item) {
            $questionId = !empty($item['pregunta_id'])
                ? (int) $item['pregunta_id']
                : null;

            if ($questionId !== null) {
                if (
                    !$baseQuestions->has($questionId)
                    || in_array($questionId, $seenPreparedQuestions, true)
                ) {
                    throw ValidationException::withMessages([
                        'preguntas' => 'Una pregunta preparada no pertenece al formulario vigente o está duplicada.',
                    ]);
                }

                $seenPreparedQuestions[] = $questionId;
                $questionText = (string) $baseQuestions[$questionId]->pregunta;
                $key = "preparada-{$questionId}";
                $origin = 'preparada';
            } else {
                $questionText = trim((string) ($item['texto'] ?? ''));
                $key = trim((string) ($item['clave'] ?? ''));

                if ($key === '') {
                    $key = 'diligencia-' . ($index + 1);
                }

                $origin = 'diligencia';
            }

            if (in_array($key, $seenKeys, true)) {
                throw ValidationException::withMessages([
                    'preguntas' => 'Hay dos preguntas con el mismo identificador. Actualiza la página e inténtalo nuevamente.',
                ]);
            }

            $seenKeys[] = $key;
            $snapshot[] = [
                'pregunta_id' => $questionId,
                'clave' => $key,
                'texto' => $questionText,
                'tipo' => 'texto',
                'opciones' => null,
                'requerida' => false,
                'orden' => count($snapshot) + 1,
                'respuesta' => trim((string) ($item['respuesta'] ?? '')),
                'origen' => $origin,
            ];
        }

        $missingPreparedQuestions = $baseQuestions->keys()
            ->map(static fn ($id) => (int) $id)
            ->diff($seenPreparedQuestions);

        if ($missingPreparedQuestions->isNotEmpty()) {
            throw ValidationException::withMessages([
                'preguntas' => 'El acta debe conservar todas las preguntas preparadas antes de la diligencia.',
            ]);
        }

        return $snapshot;
    }

    /**
     * @param array<int, array<string, mixed>> $witnesses
     * @return array<int, array<string, string>>
     */
    private function cleanWitnesses(array $witnesses): array
    {
        return collect($witnesses)
            ->map(fn (array $witness): array => [
                'nombre' => trim((string) ($witness['nombre'] ?? '')),
                'cargo' => trim((string) ($witness['cargo'] ?? '')),
            ])
            ->filter(fn (array $witness): bool => $witness['nombre'] !== '' || $witness['cargo'] !== '')
            ->values()
            ->all();
    }

    private function readyQuestionnaire(
        FaltaDisciplinaria $process,
        User $actor
    ): Cuestionario {
        $this->ensureEnabledAndReady($actor);
        $this->ensureStateAllowsDraft($process);
        $this->ensureCitationReady($process);
        $questionnaire = $this->questionnaires->latestClosed($process);

        if ($questionnaire === null) {
            throw ValidationException::withMessages([
                'cuestionario' => 'Cierra la preparación de preguntas antes de diligenciar el acta.',
            ]);
        }

        return $questionnaire;
    }

    private function ensureStateAllowsDraft(FaltaDisciplinaria $process): void
    {
        if ((int) $process->estado !== 2) {
            throw ValidationException::withMessages([
                'estado' => 'El acta solo puede prepararse durante la etapa de descargos.',
            ]);
        }
    }

    private function ensureCitationReady(FaltaDisciplinaria $process): void
    {
        if (
            !Schema::hasTable('documentos_disciplinarios')
            || !Schema::hasColumns('documentos_disciplinarios', ['tipo', 'vigente'])
        ) {
            throw new RuntimeException('Las migraciones de documentos disciplinarios no están aplicadas.');
        }

        $citationDocument = $process->documentos()
            ->where('tipo', 'citation')
            ->where('vigente', true)
            ->first();

        if (
            $citationDocument === null
            || !DisciplinaryWorkflow::usesCurrentCitationTemplate(
                $citationDocument->metadata
            )
        ) {
            throw ValidationException::withMessages([
                'citacion' => 'Genera la citación vigente con su formulación de cargos antes de preparar el acta.',
            ]);
        }
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function ensureEnabledAndReady(User $actor): void
    {
        if (!DisciplinaryWorkflow::enabled()) {
            throw new LogicException('El acta disciplinaria del flujo nuevo no está habilitada.');
        }

        if (!DisciplinaryWorkflow::roleCan((int) $actor->role_id, 'manage')) {
            throw new AuthorizationException('No tienes permiso para gestionar actas de descargos.');
        }

        $missingColumns = array_values(array_diff(
            self::HEARING_COLUMNS,
            Schema::getColumnListing('descargos')
        ));

        if ($missingColumns !== []) {
            throw new RuntimeException(
                'Faltan columnas requeridas en descargos: ' . implode(', ', $missingColumns)
            );
        }
    }
}
