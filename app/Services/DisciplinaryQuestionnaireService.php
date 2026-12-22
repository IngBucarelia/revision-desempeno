<?php

namespace App\Services;

use App\Models\Cuestionario;
use App\Models\Descargo;
use App\Models\FaltaDisciplinaria;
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

class DisciplinaryQuestionnaireService
{
    private const QUESTIONNAIRE_COLUMNS = [
        'version',
        'estado',
        'cerrado_at',
    ];

    private const RESPONSE_COLUMNS = [
        'cuestionario_id',
        'pregunta_id',
        'falta_disciplinaria_id',
        'respuesta',
    ];

    /**
     * @param array<string, mixed> $data
     */
    public function create(
        FaltaDisciplinaria $process,
        User $actor,
        array $data = []
    ): Cuestionario {
        $this->ensureEnabledAndReady($actor, $process);

        return DB::transaction(function () use ($process): Cuestionario {
            $lockedProcess = $this->lockProcess($process);

            if (Descargo::query()
                ->where('falta_disciplinaria_id', $lockedProcess->getKey())
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'cuestionario' => 'El acta ya fue iniciada. Las preguntas nuevas se agregan desde la diligencia.',
                ]);
            }

            $openQuestionnaire = Cuestionario::query()
                ->where('falta_disciplinaria_id', $lockedProcess->getKey())
                ->where('estado', 'borrador')
                ->latest('version')
                ->first();

            if ($openQuestionnaire !== null) {
                if (!$openQuestionnaire->preguntas()->exists()) {
                    $this->createDefaultQuestions($openQuestionnaire);
                }

                return $openQuestionnaire->load('preguntas');
            }

            $version = ((int) Cuestionario::query()
                ->where('falta_disciplinaria_id', $lockedProcess->getKey())
                ->max('version')) + 1;

            $questionnaire = Cuestionario::create([
                'falta_disciplinaria_id' => $lockedProcess->getKey(),
                'titulo' => config(
                    'disciplinary_workflow.questionnaire.default_title',
                    'Preguntas para la diligencia de descargos'
                ),
                'descripcion' => null,
                'activo' => true,
                'version' => $version,
                'estado' => 'borrador',
            ]);

            $this->createDefaultQuestions($questionnaire);

            return $questionnaire->load('preguntas');
        });
    }

    private function createDefaultQuestions(Cuestionario $questionnaire): void
    {
        foreach (config('disciplinary_workflow.questionnaire.default_questions', []) as $order => $question) {
            $questionnaire->preguntas()->create([
                'pregunta' => $question,
                'tipo' => 'texto',
                'opciones' => null,
                'requerida' => false,
                'orden' => (int) $order,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addQuestion(
        FaltaDisciplinaria $process,
        User $actor,
        Cuestionario $questionnaire,
        array $data
    ): Pregunta {
        $this->ensureEnabledAndReady($actor, $process);
        $this->ensureQuestionnaireBelongsToProcess($questionnaire, $process);

        $validated = Validator::make($data, [
            'pregunta' => ['required', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use ($process, $questionnaire, $validated): Pregunta {
            $this->lockProcess($process);
            $lockedQuestionnaire = Cuestionario::query()
                ->lockForUpdate()
                ->findOrFail($questionnaire->getKey());
            $this->ensureEditable($lockedQuestionnaire);

            $order = ((int) Pregunta::query()
                ->where('cuestionario_id', $lockedQuestionnaire->getKey())
                ->max('orden')) + 1;

            return Pregunta::create([
                'cuestionario_id' => $lockedQuestionnaire->getKey(),
                'pregunta' => trim((string) $validated['pregunta']),
                'tipo' => 'texto',
                'opciones' => null,
                'requerida' => false,
                'orden' => $order,
            ]);
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateQuestion(
        FaltaDisciplinaria $process,
        User $actor,
        Cuestionario $questionnaire,
        Pregunta $question,
        array $data
    ): Pregunta {
        $this->ensureEnabledAndReady($actor, $process);
        $this->ensureQuestionnaireBelongsToProcess($questionnaire, $process);

        if ((int) $question->cuestionario_id !== (int) $questionnaire->getKey()) {
            throw ValidationException::withMessages([
                'pregunta' => 'La pregunta no pertenece al cuestionario seleccionado.',
            ]);
        }

        $validated = Validator::make($data, [
            'pregunta' => ['required', 'string', 'max:5000'],
        ], [
            'pregunta.required' => 'Escribe el texto de la pregunta.',
            'pregunta.max' => 'La pregunta no puede superar los 5000 caracteres.',
        ])->validate();

        return DB::transaction(function () use (
            $process,
            $questionnaire,
            $question,
            $validated
        ): Pregunta {
            $this->lockProcess($process);
            $lockedQuestionnaire = Cuestionario::query()
                ->lockForUpdate()
                ->findOrFail($questionnaire->getKey());
            $this->ensureEditable($lockedQuestionnaire);
            $lockedQuestion = Pregunta::query()
                ->lockForUpdate()
                ->findOrFail($question->getKey());

            if ((int) $lockedQuestion->cuestionario_id !== (int) $lockedQuestionnaire->getKey()) {
                throw ValidationException::withMessages([
                    'pregunta' => 'La pregunta no pertenece al cuestionario seleccionado.',
                ]);
            }

            $lockedQuestion->pregunta = trim((string) $validated['pregunta']);
            $lockedQuestion->save();

            return $lockedQuestion->refresh();
        });
    }

    public function close(
        FaltaDisciplinaria $process,
        User $actor,
        Cuestionario $questionnaire
    ): Cuestionario {
        $this->ensureEnabledAndReady($actor, $process);
        $this->ensureQuestionnaireBelongsToProcess($questionnaire, $process);

        return DB::transaction(function () use ($process, $questionnaire): Cuestionario {
            $this->lockProcess($process);
            $lockedQuestionnaire = Cuestionario::query()
                ->lockForUpdate()
                ->findOrFail($questionnaire->getKey());
            $this->ensureEditable($lockedQuestionnaire);

            $questions = Pregunta::query()
                ->where('cuestionario_id', $lockedQuestionnaire->getKey())
                ->orderBy('orden')
                ->get();

            if ($questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'preguntas' => 'Agrega al menos una pregunta antes de cerrar la preparación.',
                ]);
            }

            $lockedQuestionnaire->estado = 'cerrado';
            $lockedQuestionnaire->cerrado_at = now();
            $lockedQuestionnaire->save();

            return $lockedQuestionnaire->refresh();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function snapshot(FaltaDisciplinaria $process, Cuestionario $questionnaire): array
    {
        $this->ensureQuestionnaireBelongsToProcess($questionnaire, $process);

        if ($questionnaire->estado !== 'cerrado') {
            throw ValidationException::withMessages([
                'cuestionario' => 'Cierra el cuestionario antes de utilizarlo en el acta.',
            ]);
        }

        $questions = Pregunta::query()
            ->where('cuestionario_id', $questionnaire->getKey())
            ->orderBy('orden')
            ->get();
        $answers = Respuesta::query()
            ->where('falta_disciplinaria_id', $process->getKey())
            ->whereIn('pregunta_id', $questions->pluck('id'))
            ->pluck('respuesta', 'pregunta_id');

        return $questions->map(function (Pregunta $question) use ($answers): array {
            return [
                'pregunta_id' => $question->getKey(),
                'clave' => 'preparada-' . $question->getKey(),
                'texto' => $question->pregunta,
                'tipo' => 'texto',
                'opciones' => null,
                'requerida' => false,
                'orden' => (int) $question->orden,
                'respuesta' => (string) ($answers[$question->getKey()] ?? ''),
                'origen' => 'preparada',
            ];
        })->all();
    }

    public function latestClosed(FaltaDisciplinaria $process): ?Cuestionario
    {
        $latest = Cuestionario::query()
            ->where('falta_disciplinaria_id', $process->getKey())
            ->latest('version')
            ->first();

        return $latest?->estado === 'cerrado' ? $latest : null;
    }

    private function lockProcess(FaltaDisciplinaria $process): FaltaDisciplinaria
    {
        $locked = FaltaDisciplinaria::query()
            ->lockForUpdate()
            ->findOrFail($process->getKey());

        if ((int) $locked->estado !== 2) {
            throw ValidationException::withMessages([
                'estado' => 'El cuestionario solo puede modificarse durante la etapa de descargos.',
            ]);
        }

        return $locked;
    }

    private function ensureProcessInHearing(FaltaDisciplinaria $process): void
    {
        $freshProcess = FaltaDisciplinaria::query()
            ->whereKey($process->getKey())
            ->firstOrFail();

        if ((int) $freshProcess->estado !== 2) {
            throw ValidationException::withMessages([
                'estado' => 'El cuestionario solo puede modificarse durante la etapa de descargos.',
            ]);
        }

        if (
            !Schema::hasTable('documentos_disciplinarios')
            || !Schema::hasColumns('documentos_disciplinarios', ['tipo', 'vigente'])
        ) {
            throw new RuntimeException('Las migraciones de documentos disciplinarios no están aplicadas.');
        }

        $citationDocument = $freshProcess->documentos()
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
                'citacion' => 'Genera la citación vigente con su formulación de cargos antes de preparar las preguntas.',
            ]);
        }
    }

    private function ensureQuestionnaireBelongsToProcess(
        Cuestionario $questionnaire,
        FaltaDisciplinaria $process
    ): void {
        if ((int) $questionnaire->falta_disciplinaria_id !== (int) $process->getKey()) {
            throw ValidationException::withMessages([
                'cuestionario' => 'El cuestionario no pertenece al proceso disciplinario seleccionado.',
            ]);
        }
    }

    private function ensureEditable(Cuestionario $questionnaire): void
    {
        if (Descargo::query()
            ->where('falta_disciplinaria_id', $questionnaire->falta_disciplinaria_id)
            ->exists()
        ) {
            throw ValidationException::withMessages([
                'cuestionario' => 'El acta ya fue iniciada. Las nuevas preguntas se agregan durante la diligencia.',
            ]);
        }
    }

    private function ensureEnabledAndReady(User $actor, FaltaDisciplinaria $process): void
    {
        if (!DisciplinaryWorkflow::enabled()) {
            throw new LogicException('El formulario disciplinario del flujo nuevo no está habilitado.');
        }

        if (!DisciplinaryWorkflow::roleCan((int) $actor->role_id, 'manage')) {
            throw new AuthorizationException('No tienes permiso para gestionar cuestionarios disciplinarios.');
        }

        if (
            !Schema::hasColumns('cuestionarios', self::QUESTIONNAIRE_COLUMNS)
            || !Schema::hasColumns('respuestas', self::RESPONSE_COLUMNS)
        ) {
            throw new RuntimeException('Las migraciones del cuestionario disciplinario no están aplicadas.');
        }

        $this->ensureProcessInHearing($process);
    }
}
