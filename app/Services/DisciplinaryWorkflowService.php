<?php

namespace App\Services;

use App\Models\FaltaDisciplinaria;
use App\Models\MovimientoProceso;
use App\Models\User;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use Throwable;

class DisciplinaryWorkflowService
{
    private const PROCESS_COLUMNS = [
        'workflow_version',
        'comentarios_descargos',
        'formulacion_cargos',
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
        'fecha_citacion',
        'hora_citacion',
        'lugar_citacion',
        'medio_notificacion_citacion',
        'fecha_envio_aviso',
    ];

    private const MOVEMENT_COLUMNS = [
        'codigo_proceso',
        'estado_anterior',
        'estado_nuevo',
        'comentarios',
    ];

    /**
     * @param array<string, mixed> $data
     */
    public function scheduleHearing(FaltaDisciplinaria $process, User $actor, array $data): FaltaDisciplinaria
    {
        $validated = Validator::make($data, [
            'comentarios_gestion_humana' => ['nullable', 'string', 'max:3000'],
            'descripcion_falta' => ['required', 'string', 'max:10000'],
            'evidencias_adicionales' => ['nullable', 'string', 'max:10000'],
            'conclusion_preliminar' => ['required', 'string', 'max:10000'],
            'fundamentos_normativos' => ['required', 'string', 'max:10000'],
            'clausulas_contractuales' => ['nullable', 'string', 'max:10000'],
            'fecha_citacion' => ['required', 'date'],
            'hora_citacion' => ['required', 'date_format:H:i'],
            'lugar_citacion' => ['required', 'string', 'max:255'],
            'medio_notificacion_citacion' => ['required', 'string', 'max:50'],
            'motivo_reprogramacion' => ['nullable', 'string', 'max:3000'],
            'anexos_citacion' => ['nullable', 'array', 'max:10'],
            'anexos_citacion.*' => [
                'file',
                'max:10240',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt',
            ],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'anexos_citacion.max' => 'Puedes adjuntar máximo 10 archivos por vez.',
            'anexos_citacion.*.file' => 'Cada anexo debe ser un archivo válido.',
            'anexos_citacion.*.max' => 'Cada anexo no puede superar los 10 MB.',
            'anexos_citacion.*.mimes' => 'Tipo de archivo no permitido. Usa PDF, imagen, Word, Excel o TXT.',
        ], [
            'descripcion_falta' => 'hechos objeto de cargos',
            'conclusion_preliminar' => 'conclusión preliminar',
            'fundamentos_normativos' => 'normas y artículos',
            'fecha_citacion' => 'fecha de citación',
            'hora_citacion' => 'hora',
            'lugar_citacion' => 'lugar',
            'medio_notificacion_citacion' => 'medio de notificación',
            'anexos_citacion' => 'archivos anexos',
        ])->validate();
        $this->ensureEnabledAndReady($actor, 'manage');
        $newAttachments = $this->storeCitationAttachments(
            $process,
            $validated['anexos_citacion'] ?? []
        );

        try {
            if ((int) $process->estado !== 1) {
                if (
                    (int) $process->estado > 2
                    && !DisciplinaryWorkflow::roleCan((int) $actor->role_id, 'deactivate')
                ) {
                    throw new AuthorizationException('Solo un administrador puede editar una citación después de iniciada la audiencia.');
                }

                return DB::transaction(function () use (
                    $process,
                    $actor,
                    $validated,
                    $newAttachments
                ): FaltaDisciplinaria {
                    $locked = FaltaDisciplinaria::query()
                        ->lockForUpdate()
                        ->findOrFail($process->getKey());

                    if (!in_array((int) $locked->estado, [2, 3, 4, 5], true)) {
                        throw ValidationException::withMessages([
                            'estado' => 'La citación ya no se encuentra en una etapa editable.',
                        ]);
                    }

                    $wasNotified = !empty($locked->fecha_envio_aviso);
                    $scheduleChanged = (
                        (string) $locked->fecha_citacion !== (string) $validated['fecha_citacion']
                        || substr((string) $locked->hora_citacion, 0, 5) !== (string) $validated['hora_citacion']
                        || trim((string) $locked->lugar_citacion) !== trim((string) $validated['lugar_citacion'])
                    );

                    if (
                        $wasNotified
                        && $scheduleChanged
                        && empty(trim((string) ($validated['motivo_reprogramacion'] ?? '')))
                    ) {
                        throw ValidationException::withMessages([
                            'motivo_reprogramacion' => 'Indica el motivo por el cual se reprograma una citación ya notificada.',
                        ]);
                    }

                    $this->applyCitationData($locked, $validated, $newAttachments);
                    $locked->fecha_envio_aviso = null;
                    $locked->save();

                    $this->recordMovement(
                        $locked,
                        $actor,
                        (int) $locked->estado,
                        (int) $locked->estado,
                        'Citación y formulación de cargos actualizadas',
                        $validated['motivo_reprogramacion']
                            ?? $validated['comentarios_gestion_humana']
                    );

                    return $locked->refresh();
                });
            }

            return $this->transition(
                $process,
                2,
                $actor,
                'Citación y formulación de cargos programadas',
                function (FaltaDisciplinaria $locked) use ($validated, $newAttachments): void {
                    $this->applyCitationData($locked, $validated, $newAttachments);
                },
                $validated['comentarios_gestion_humana'] ?? $validated['conclusion_preliminar']
            );
        } catch (Throwable $exception) {
            $this->deleteCitationAttachments($newAttachments);
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function skipHearing(FaltaDisciplinaria $process, User $actor, array $data): FaltaDisciplinaria
    {
        $validated = Validator::make($data, [
            'comentarios_gestion_humana' => ['required', 'string', 'max:3000'],
            'motivo_omision_descargos' => ['required', 'string', 'max:3000'],
        ])->validate();

        return $this->transition(
            $process,
            3,
            $actor,
            'Descargos omitidos con justificación',
            function (FaltaDisciplinaria $locked) use ($validated): void {
                $locked->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
                $locked->motivo_omision_descargos = $validated['motivo_omision_descargos'];
            },
            $validated['motivo_omision_descargos']
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function recordDisciplinaryResponse(
        FaltaDisciplinaria $process,
        User $actor,
        array $data,
        ?callable $beforeCommit = null
    ): FaltaDisciplinaria {
        $validated = Validator::make($data, [
            'comentarios_descargos' => ['required', 'string', 'max:5000'],
            'comentarios_gestion_humana' => ['nullable', 'string', 'max:3000'],
        ])->validate();

        return $this->transition(
            $process,
            3,
            $actor,
            'Descargos presentados',
            function (FaltaDisciplinaria $locked) use ($validated, $beforeCommit): void {
                $locked->comentarios_descargos = $validated['comentarios_descargos'];
                $locked->descargo = 1;

                if (!empty($validated['comentarios_gestion_humana'])) {
                    $locked->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
                }

                if ($beforeCommit !== null) {
                    $beforeCommit($locked);
                }
            },
            $validated['comentarios_descargos']
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function recordCitationNotification(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): FaltaDisciplinaria {
        $validated = Validator::make($data, [
            'fecha_envio_aviso' => ['required', 'date'],
            'medio_notificacion_citacion' => [
                'required',
                'string',
                Rule::in([
                    'Notificación física',
                    'Correo electrónico',
                    'WhatsApp',
                    'Teléfono',
                    'Otro',
                ]),
            ],
            'comentarios' => ['nullable', 'string', 'max:3000'],
        ], [
            'fecha_envio_aviso.required' => 'La fecha de notificación es obligatoria.',
            'fecha_envio_aviso.date' => 'La fecha de notificación no es válida.',
            'medio_notificacion_citacion.required' => 'Selecciona el medio de notificación.',
            'medio_notificacion_citacion.in' => 'Selecciona un medio de notificación válido.',
            'comentarios.max' => 'Las observaciones no pueden superar los 3000 caracteres.',
        ])->validate();

        $this->ensureEnabledAndReady($actor, 'manage');

        return DB::transaction(function () use ($process, $actor, $validated): FaltaDisciplinaria {
            $locked = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());

            if ((int) $locked->estado !== 2) {
                throw ValidationException::withMessages([
                    'estado' => 'La citación solo puede notificarse mientras el proceso está en descargos.',
                ]);
            }

            if (
                !Schema::hasTable('documentos_disciplinarios')
                || !Schema::hasColumns('documentos_disciplinarios', ['tipo', 'vigente'])
            ) {
                throw new RuntimeException('Las migraciones de documentos disciplinarios no están aplicadas.');
            }

            $citationDocument = $locked->documentos()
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
                    'citacion' => 'Genera la citación vigente con su formulación de cargos antes de registrar la notificación.',
                ]);
            }

            $locked->fecha_envio_aviso = Carbon::parse($validated['fecha_envio_aviso']);
            $locked->medio_notificacion_citacion = $validated['medio_notificacion_citacion'];
            $citationData = is_array($locked->formulacion_cargos)
                ? $locked->formulacion_cargos
                : [];
            $notifications = is_array($citationData['notificaciones'] ?? null)
                ? $citationData['notificaciones']
                : [];
            $notifications[] = [
                'id' => Str::uuid()->toString(),
                'fecha' => Carbon::parse($validated['fecha_envio_aviso'])->toDateString(),
                'medio' => $validated['medio_notificacion_citacion'],
                'observaciones' => $this->nullableText($validated['comentarios'] ?? null),
                'registrado_por' => (string) ($actor->name ?? 'Usuario del sistema'),
                'registrado_por_id' => $actor->getKey(),
                'registrado_at' => now()->toIso8601String(),
            ];
            $citationData['notificaciones'] = array_values($notifications);
            $locked->formulacion_cargos = $citationData;
            $locked->save();

            $this->recordMovement(
                $locked,
                $actor,
                2,
                2,
                'Citación notificada',
                $validated['comentarios'] ?? 'Se registró la notificación de la citación.'
            );

            return $locked->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function recordDecision(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): FaltaDisciplinaria {
        $validated = Validator::make($data, [
            'decision_principal' => ['required', 'string', Rule::in(DisciplinaryWorkflow::decisionKeys())],
            'comentarios_gestion_humana' => ['required', 'string', 'max:3000'],
            'compromiso' => ['sometimes', 'boolean'],
            'llamado_atencion' => ['sometimes', 'boolean'],
            'motivo_cierre' => ['nullable', 'string', 'max:3000'],
            'fecha_decision' => ['nullable', 'date'],
        ])->validate();

        $decision = $validated['decision_principal'];
        $closesImmediately = DisciplinaryWorkflow::closesImmediately($decision);

        if (
            !$closesImmediately
            && !DisciplinaryWorkflow::isAppealable($decision)
        ) {
            throw new LogicException("La decisión {$decision} no define un cierre ni una ruta de apelación.");
        }

        if (
            $closesImmediately
            && empty(trim((string) ($validated['motivo_cierre'] ?? '')))
        ) {
            throw ValidationException::withMessages([
                'motivo_cierre' => 'La decisión de cierre requiere un motivo.',
            ]);
        }

        if (
            $decision === 'close_without_sanction'
            && ($validated['llamado_atencion'] ?? false)
        ) {
            throw ValidationException::withMessages([
                'llamado_atencion' => 'Cerrar sin sanción no puede combinarse con llamado de atención.',
            ]);
        }

        $decisionDate = Carbon::parse($validated['fecha_decision'] ?? now());
        $targetState = $closesImmediately ? 6 : 4;

        return $this->transition(
            $process,
            $targetState,
            $actor,
            $closesImmediately ? 'Proceso cerrado con primera decisión' : 'Primera decisión registrada',
            function (FaltaDisciplinaria $locked) use ($validated, $decision, $decisionDate, $closesImmediately): void {
                $this->applyDecisionFlags(
                    $locked,
                    $decision,
                    (bool) ($validated['compromiso'] ?? false),
                    (bool) ($validated['llamado_atencion'] ?? false)
                );

                $locked->decision_principal = $decision;
                $locked->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
                $locked->motivo_cierre = $validated['motivo_cierre'] ?? null;
                $locked->fecha_primera_decision = $decisionDate;
                $locked->fecha_limite_apelacion = $closesImmediately
                    ? null
                    : $this->appealDeadline($decisionDate);
                $locked->apelo = null;
                $locked->comentario_apelacion = null;
                $locked->respondio_apelacion = null;
                $locked->respuesta_apelacion = null;
                $locked->fecha_apelacion = null;
                $locked->fecha_respuesta_apelacion = null;
                $locked->fecha_notificacion_final = null;
                $locked->resultado_final = null;
                $locked->fecha_decision_final = null;

                if ($closesImmediately) {
                    $locked->resultado_final = $decision;
                    $locked->fecha_decision_final = $decisionDate;
                }
            },
            $validated['motivo_cierre'] ?? $validated['comentarios_gestion_humana']
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateFirstDecision(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): FaltaDisciplinaria {
        $this->ensureEnabledAndReady($actor, 'deactivate');
        $validated = Validator::make($data, [
            'comentarios_gestion_humana' => ['required', 'string', 'max:3000'],
            'compromiso' => ['sometimes', 'boolean'],
            'llamado_atencion' => ['sometimes', 'boolean'],
            'motivo_cierre' => ['nullable', 'string', 'max:3000'],
            'fecha_decision' => ['nullable', 'date'],
        ], [
            'comentarios_gestion_humana.required' => 'Los fundamentos de la decisión son obligatorios.',
        ])->validate();
        $decisionDate = Carbon::parse($validated['fecha_decision'] ?? now());

        return DB::transaction(function () use (
            $process,
            $actor,
            $validated,
            $decisionDate
        ): FaltaDisciplinaria {
            $locked = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());

            if ((int) $locked->estado !== 4) {
                throw ValidationException::withMessages([
                    'estado' => 'La primera decisión solo puede editarse antes de registrar una apelación.',
                ]);
            }

            $decision = $this->decisionForLegacyProcess($locked);
            $this->applyDecisionFlags(
                $locked,
                $decision,
                (bool) ($validated['compromiso'] ?? false),
                (bool) ($validated['llamado_atencion'] ?? false)
            );
            $locked->decision_principal = $decision;
            $locked->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
            $locked->motivo_cierre = $validated['motivo_cierre'] ?? $locked->motivo_cierre;
            $locked->fecha_primera_decision = $decisionDate;
            $locked->fecha_limite_apelacion = $this->appealDeadline($decisionDate);
            $locked->save();

            $this->recordMovement(
                $locked,
                $actor,
                4,
                4,
                'Primera decisión actualizada',
                $validated['comentarios_gestion_humana']
            );

            return $locked->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function confirmNoAppeal(
        FaltaDisciplinaria $process,
        User $actor,
        array $data = []
    ): FaltaDisciplinaria {
        $validated = Validator::make($data, [
            'fecha_confirmacion' => ['nullable', 'date'],
            'comentarios' => ['nullable', 'string', 'max:3000'],
        ])->validate();

        $confirmationDate = Carbon::parse($validated['fecha_confirmacion'] ?? now());

        return $this->transition(
            $process,
            6,
            $actor,
            'No apelación confirmada',
            function (FaltaDisciplinaria $locked) use ($confirmationDate): void {
                $decision = $this->decisionForLegacyProcess($locked);

                $locked->decision_principal = $locked->decision_principal ?: $decision;
                $locked->resultado_final = $decision;
                $locked->apelo = 0;
                $locked->fecha_decision_final = $confirmationDate;
                $locked->fecha_limite_apelacion = null;
            },
            $validated['comentarios'] ?? 'El trabajador no presentó apelación.'
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function recordAppeal(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): array {
        $validated = Validator::make($data, [
            'comentario_apelacion' => ['nullable', 'string', 'max:5000'],
            'fecha_apelacion' => ['nullable', 'date'],
            'archivo_apelacion' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:pdf,jpg,jpeg,png',
            ],
        ], [
            'archivo_apelacion.file' => 'El documento de apelación debe ser un archivo válido.',
            'archivo_apelacion.max' => 'El archivo de apelación no puede superar los 10 MB.',
            'archivo_apelacion.mimes' => 'Adjunta un PDF o una imagen JPG/PNG.',
        ])->validate();

        if (
            trim((string) ($validated['comentario_apelacion'] ?? '')) === ''
            && empty($validated['archivo_apelacion'])
        ) {
            throw ValidationException::withMessages([
                'archivo_apelacion' => 'Adjunta el PDF o la imagen de la apelación, o escribe una observación.',
            ]);
        }

        $appealDate = Carbon::parse($validated['fecha_apelacion'] ?? now());
        $attachment = $this->storeAppealAttachment(
            $process,
            $validated['archivo_apelacion'] ?? null
        );
        $comment = trim((string) ($validated['comentario_apelacion'] ?? ''));

        try {
            $updatedProcess = $this->transition(
                $process,
                5,
                $actor,
                'Apelación registrada',
                function (FaltaDisciplinaria $locked) use ($comment, $appealDate): void {
                    $decision = $this->decisionForLegacyProcess($locked);

                    if (!DisciplinaryWorkflow::isAppealable($decision)) {
                        throw ValidationException::withMessages([
                            'apelo' => 'La decisión registrada no admite apelación.',
                        ]);
                    }

                    $locked->decision_principal = $locked->decision_principal ?: $decision;
                    $locked->apelo = 1;
                    $locked->comentario_apelacion = $comment !== ''
                        ? $comment
                        : 'Apelación presentada mediante archivo adjunto.';
                    $locked->fecha_apelacion = $appealDate;
                    $locked->respondio_apelacion = null;
                    $locked->respuesta_apelacion = null;
                },
                $comment !== ''
                    ? $comment
                    : 'Se registró la apelación mediante archivo adjunto.'
            );

            return [
                'process' => $updatedProcess,
                'attachment' => $attachment,
            ];
        } catch (Throwable $exception) {
            if ($attachment !== null) {
                $this->deleteCitationAttachments([$attachment]);
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function resolveAppeal(
        FaltaDisciplinaria $process,
        User $actor,
        array $data
    ): FaltaDisciplinaria {
        $validated = Validator::make($data, [
            'respuesta_apelacion' => ['required', 'string', 'max:5000'],
            'resolucion_apelacion' => [
                'required',
                'string',
                Rule::in(DisciplinaryWorkflow::appealResolutionKeys()),
            ],
            'decision_final' => ['nullable', 'string', Rule::in(DisciplinaryWorkflow::decisionKeys())],
            'fecha_respuesta' => ['nullable', 'date'],
        ])->validate();

        $resolution = DisciplinaryWorkflow::appealResolution($validated['resolucion_apelacion']);

        if (
            ($resolution['requires_final_decision'] ?? false)
            && empty($validated['decision_final'])
        ) {
            throw ValidationException::withMessages([
                'decision_final' => 'Selecciona la decisión final que reemplazará la primera decisión.',
            ]);
        }

        $responseDate = Carbon::parse($validated['fecha_respuesta'] ?? now());

        return $this->transition(
            $process,
            6,
            $actor,
            'Respuesta a apelación registrada',
            function (FaltaDisciplinaria $locked) use ($validated, $resolution, $responseDate): void {
                $originalDecision = $this->decisionForLegacyProcess($locked);

                if (($resolution['requires_final_decision'] ?? false)) {
                    $finalDecision = $validated['decision_final'];
                } elseif (!empty($resolution['final_decision'])) {
                    $finalDecision = $resolution['final_decision'];
                } else {
                    $finalDecision = $originalDecision;
                }

                if (
                    ($resolution['requires_final_decision'] ?? false)
                    && $finalDecision === $originalDecision
                ) {
                    throw ValidationException::withMessages([
                        'decision_final' => 'Selecciona una decisión distinta o usa “Confirmar la primera decisión”.',
                    ]);
                }

                if ($finalDecision !== $originalDecision) {
                    $this->applyDecisionFlags(
                        $locked,
                        $finalDecision,
                        (bool) $locked->compromiso,
                        $finalDecision !== 'close_without_sanction' && (bool) $locked->llamado_atencion
                    );
                }

                $locked->respondio_apelacion = 1;
                $locked->respuesta_apelacion = $validated['respuesta_apelacion'];
                $locked->resultado_final = $finalDecision;
                $locked->fecha_respuesta_apelacion = $responseDate;
                $locked->fecha_decision_final = $responseDate;
                $locked->fecha_limite_apelacion = null;

                if (DisciplinaryWorkflow::closesImmediately($finalDecision)) {
                    $locked->motivo_cierre = $validated['respuesta_apelacion'];
                }
            },
            $validated['respuesta_apelacion']
        );
    }

    public function deactivate(
        FaltaDisciplinaria $process,
        User $actor,
        ?string $comments = null
    ): FaltaDisciplinaria {
        $this->ensureEnabledAndReady($actor, 'deactivate');

        return DB::transaction(function () use ($process, $actor, $comments): FaltaDisciplinaria {
            $locked = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());
            $previousState = (int) $locked->estado;

            if ($previousState === 0) {
                throw ValidationException::withMessages([
                    'estado' => 'El proceso disciplinario ya está desactivado.',
                ]);
            }

            $locked->estado = 0;
            $locked->workflow_version = DisciplinaryWorkflow::version();
            $locked->save();

            $this->recordMovement(
                $locked,
                $actor,
                $previousState,
                0,
                'Desactivación',
                $comments
            );

            return $locked->refresh();
        });
    }

    /**
     * @param array<int, int> $processIds
     * @param array<string, mixed> $data
     */
    public function finalizeHistorically(
        User $actor,
        array $processIds,
        array $data
    ): int {
        $validated = Validator::make($data, [
            'decision_final' => ['required', 'string', Rule::in(DisciplinaryWorkflow::decisionKeys())],
            'fecha_decision_final' => ['required', 'date'],
            'motivo_cierre_masivo' => ['required', 'string', 'max:3000'],
        ], [
            'decision_final.required' => 'Selecciona la decisión final que se aplicará.',
            'fecha_decision_final.required' => 'Selecciona la fecha de decisión final.',
            'motivo_cierre_masivo.required' => 'Explica el motivo del cierre masivo.',
        ])->validate();

        $this->ensureEnabledAndReady($actor, 'manage');
        $ids = array_values(array_unique(array_map('intval', $processIds)));
        $finalDate = Carbon::parse($validated['fecha_decision_final']);
        $reason = trim((string) $validated['motivo_cierre_masivo']);

        return DB::transaction(function () use ($actor, $ids, $validated, $finalDate, $reason): int {
            $processes = FaltaDisciplinaria::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($processes->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'faltas' => 'Una o más faltas seleccionadas ya no están disponibles.',
                ]);
            }

            foreach ($processes as $process) {
                if (! in_array((int) $process->estado, [1, 2, 3, 4, 5], true)) {
                    throw ValidationException::withMessages([
                        'faltas' => 'La selección contiene una falta que ya está finalizada o desactivada.',
                    ]);
                }
            }

            foreach ($processes as $process) {
                $previousState = (int) $process->estado;
                $decision = (string) $validated['decision_final'];

                $this->applyDecisionFlags(
                    $process,
                    $decision,
                    (bool) $process->compromiso,
                    $decision !== 'close_without_sanction' && (bool) $process->llamado_atencion
                );

                $process->decision_principal = $decision;
                $process->resultado_final = $decision;
                $process->motivo_cierre = $reason;
                $process->fecha_primera_decision = $process->fecha_primera_decision ?: $finalDate;
                $process->fecha_decision_final = $finalDate;
                $process->fecha_limite_apelacion = null;
                $process->comentarios_gestion_humana = $process->comentarios_gestion_humana ?: $reason;
                $process->estado = 6;
                $process->workflow_version = DisciplinaryWorkflow::version();

                if ($previousState < 4) {
                    $process->apelo = 0;
                }

                if ($previousState === 5) {
                    $process->respondio_apelacion = 1;
                    $process->respuesta_apelacion = $process->respuesta_apelacion ?: $reason;
                    $process->fecha_respuesta_apelacion = $process->fecha_respuesta_apelacion ?: $finalDate;
                }

                $process->save();

                $this->recordMovement(
                    $process,
                    $actor,
                    $previousState,
                    6,
                    'Cierre masivo a decisión final',
                    $reason
                );
            }

            return $processes->count();
        });
    }

    /**
     * @param callable(FaltaDisciplinaria): void $mutation
     */
    private function transition(
        FaltaDisciplinaria $process,
        int $targetState,
        User $actor,
        string $action,
        callable $mutation,
        ?string $comments = null
    ): FaltaDisciplinaria {
        $this->ensureEnabledAndReady($actor, 'manage');

        return DB::transaction(function () use (
            $process,
            $targetState,
            $actor,
            $action,
            $mutation,
            $comments
        ): FaltaDisciplinaria {
            $locked = FaltaDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($process->getKey());
            $previousState = (int) $locked->estado;

            if (!DisciplinaryWorkflow::canTransition($previousState, $targetState)) {
                throw ValidationException::withMessages([
                    'estado' => "No es posible pasar del estado {$previousState} al estado {$targetState}.",
                ]);
            }

            $mutation($locked);
            $locked->estado = $targetState;
            $locked->workflow_version = DisciplinaryWorkflow::version();
            $locked->save();

            $this->recordMovement(
                $locked,
                $actor,
                $previousState,
                $targetState,
                $action,
                $comments
            );

            return $locked->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    private function applyCitationData(
        FaltaDisciplinaria $process,
        array $data,
        array $newAttachments = []
    ): void
    {
        $existingData = is_array($process->formulacion_cargos)
            ? $process->formulacion_cargos
            : [];
        $existingAttachments = is_array($existingData['anexos'] ?? null)
            ? $existingData['anexos']
            : [];
        $existingNotifications = is_array($existingData['notificaciones'] ?? null)
            ? $existingData['notificaciones']
            : [];

        $process->descripcion_falta = trim((string) $data['descripcion_falta']);
        $process->evidencias_adicionales = $this->nullableText(
            $data['evidencias_adicionales'] ?? null
        );
        $process->comentarios_gestion_humana = $this->nullableText(
            $data['comentarios_gestion_humana'] ?? null
        );
        $process->formulacion_cargos = [
            'conclusion_preliminar' => trim((string) $data['conclusion_preliminar']),
            'fundamentos_normativos' => trim((string) $data['fundamentos_normativos']),
            'clausulas_contractuales' => $this->nullableText(
                $data['clausulas_contractuales'] ?? null
            ),
            'anexos' => array_values(array_merge($existingAttachments, $newAttachments)),
            'notificaciones' => array_values($existingNotifications),
        ];
        $process->fecha_citacion = $data['fecha_citacion'];
        $process->hora_citacion = $data['hora_citacion'];
        $process->lugar_citacion = trim((string) $data['lugar_citacion']);
        $process->medio_notificacion_citacion = trim(
            (string) $data['medio_notificacion_citacion']
        );
    }

    /**
     * @param array<int, UploadedFile> $files
     * @return array<int, array<string, mixed>>
     */
    private function storeCitationAttachments(
        FaltaDisciplinaria $process,
        array $files
    ): array {
        $attachments = [];
        $directory = 'anexos_disciplinarios/' . $process->getKey();

        try {
            foreach ($files as $file) {
                if (!$file instanceof UploadedFile) {
                    continue;
                }

                $extension = strtolower((string) $file->getClientOriginalExtension());
                $filename = Str::uuid()->toString() . ($extension !== '' ? ".{$extension}" : '');
                $path = $file->storeAs($directory, $filename, 'local');

                if (!is_string($path) || $path === '') {
                    throw new RuntimeException('No fue posible guardar uno de los archivos anexos.');
                }

                $attachments[] = [
                    'nombre' => $file->getClientOriginalName(),
                    'ruta' => $path,
                    'mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'tamano' => (int) $file->getSize(),
                    'subido_at' => now()->toIso8601String(),
                ];
            }
        } catch (Throwable $exception) {
            $this->deleteCitationAttachments($attachments);
            throw $exception;
        }

        return $attachments;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function storeAppealAttachment(
        FaltaDisciplinaria $process,
        ?UploadedFile $file
    ): ?array {
        if ($file === null) {
            return null;
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());
        $filename = Str::uuid()->toString() . ($extension !== '' ? ".{$extension}" : '');
        $path = $file->storeAs(
            'anexos_apelacion/' . $process->getKey(),
            $filename,
            'local'
        );

        if (!is_string($path) || $path === '') {
            throw new RuntimeException('No fue posible guardar el archivo de apelación.');
        }

        return [
            'nombre' => $file->getClientOriginalName(),
            'ruta' => $path,
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'tamano' => (int) $file->getSize(),
            'subido_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $attachments
     */
    private function deleteCitationAttachments(array $attachments): void
    {
        $paths = array_values(array_filter(array_map(
            static fn (array $attachment): string => (string) ($attachment['ruta'] ?? ''),
            $attachments
        )));

        if ($paths === []) {
            return;
        }

        if (!Storage::disk('local')->delete($paths)) {
            Log::error('No fue posible eliminar uno o más anexos de citación.', [
                'paths' => $paths,
            ]);
        }
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function recordMovement(
        FaltaDisciplinaria $process,
        User $actor,
        int $previousState,
        int $newState,
        string $action,
        ?string $comments = null
    ): void {
        $movement = new MovimientoProceso();
        $movement->proceso_id = $process->getKey();
        $movement->usuario_id = $actor->getKey();
        $movement->codigo_proceso = $process->codigo ?? (string) $process->getKey();
        $movement->accion = $action;
        $movement->fecha_hora = now();
        $movement->estado_anterior = $previousState;
        $movement->estado_nuevo = $newState;
        $movement->comentarios = $comments;
        $movement->save();
    }

    private function applyDecisionFlags(
        FaltaDisciplinaria $process,
        string $decision,
        bool $commitment,
        bool $attentionCall
    ): void {
        $process->compromiso = $commitment ? 1 : 0;
        $process->llamado_atencion = ($decision === 'attention_call' || $attentionCall) ? 1 : 0;
        $process->sancion = $decision === 'sanction' ? 1 : 0;
        $process->suspencion = $decision === 'suspension' ? 1 : 0;
        $process->terminacion_contrato = $decision === 'contract_termination' ? 1 : 0;
    }

    private function decisionForLegacyProcess(FaltaDisciplinaria $process): string
    {
        if (!empty($process->decision_principal)) {
            $decision = (string) $process->decision_principal;

            if (!in_array($decision, DisciplinaryWorkflow::decisionKeys(), true)) {
                throw ValidationException::withMessages([
                    'decision_principal' => 'La decisión principal guardada no corresponde a una opción configurada.',
                ]);
            }

            return $decision;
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

        if ((int) $process->llamado_atencion === 1 && count($decisions) === 0) {
            $decisions[] = 'attention_call';
        }

        $decisions = array_values(array_unique($decisions));

        if (count($decisions) !== 1) {
            throw ValidationException::withMessages([
                'decision_principal' => 'No se puede determinar una decisión principal única en este registro histórico.',
            ]);
        }

        return $decisions[0];
    }

    private function appealDeadline(Carbon $decisionDate): string
    {
        $deadline = $decisionDate->copy()->startOfDay();
        $remainingDays = max(0, DisciplinaryWorkflow::appealBusinessDays());

        while ($remainingDays > 0) {
            $deadline->addDay();

            if (!$deadline->isWeekend()) {
                $remainingDays--;
            }
        }

        return $deadline->toDateString();
    }

    private function ensureEnabledAndReady(User $actor, string $permission): void
    {
        if (!DisciplinaryWorkflow::enabled()) {
            throw new LogicException('El flujo disciplinario nuevo no está habilitado.');
        }

        if (!DisciplinaryWorkflow::roleCan((int) $actor->role_id, $permission)) {
            throw new AuthorizationException('No tienes permiso para modificar este proceso disciplinario.');
        }

        if (
            !Schema::hasTable('faltas_disciplinarias')
            || !Schema::hasColumns('faltas_disciplinarias', self::PROCESS_COLUMNS)
        ) {
            throw new RuntimeException('Las migraciones del flujo disciplinario no están aplicadas.');
        }

        if (
            !Schema::hasTable('movimientos_procesos')
            || !Schema::hasColumns('movimientos_procesos', self::MOVEMENT_COLUMNS)
        ) {
            throw new RuntimeException('Las migraciones de movimientos disciplinarios no están aplicadas.');
        }
    }
}
