<?php

namespace App\Http\Controllers;

use App\Models\Cuestionario;
use App\Models\DocumentoDisciplinario;
use App\Models\Empleado;
use App\Models\FaltaDisciplinaria;
use App\Models\Pregunta;
use App\Models\User;
use App\Services\DisciplinaryDocumentService;
use App\Services\DisciplinaryHearingService;
use App\Services\DisciplinaryLegacyService;
use App\Services\DisciplinaryQuestionnaireService;
use App\Services\DisciplinaryWorkflowService;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Throwable;

class DisciplinaryProcessController extends Controller
{
    public function __construct(
        private readonly DisciplinaryWorkflowService $workflow,
        private readonly DisciplinaryDocumentService $documents,
        private readonly DisciplinaryQuestionnaireService $questionnaires,
        private readonly DisciplinaryHearingService $hearings,
        private readonly DisciplinaryLegacyService $legacy
    ) {
    }

    public function process(int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $state = (int) $process->estado;

        if ($state === 1) {
            return redirect()->route('faltas_disciplinarias.proceso.citation', $process->getKey());
        }

        if ($state === 2) {
            $citationDocument = $process->documentos()
                ->where('tipo', 'citation')
                ->where('vigente', true)
                ->first();
            $citationReady = $citationDocument !== null
                && DisciplinaryWorkflow::usesCurrentCitationTemplate(
                    $citationDocument->metadata
                );

            if (!$citationReady) {
                return redirect()->route('faltas_disciplinarias.proceso.citation', $process->getKey());
            }

            $latestQuestionnaire = $process->cuestionarios()
                ->latest('version')
                ->first();

            if ($latestQuestionnaire === null || $latestQuestionnaire->estado !== 'cerrado') {
                return redirect()->route('faltas_disciplinarias.proceso.questionnaire', $process->getKey());
            }

            return redirect()->route('faltas_disciplinarias.proceso.hearing', $process->getKey());
        }

        return redirect()->route('faltas_disciplinarias.proceso.decision', $process->getKey());
    }

    public function citation(int $id)
    {
        $process = $this->readableProcess($id);
        $signer = $this->citationSigner();

        return view('faltas_disciplinarias.workflow.citation', [
            'proceso' => $process,
            'citationSigner' => $signer,
            'citationSignaturePath' => $this->citationSignaturePath($signer),
            'legacyDiagnosis' => $this->legacy->diagnose($process),
            'documentos' => $process->documentos()
                ->where('tipo', 'citation')
                ->where('vigente', true)
                ->latest('fecha_generacion')
                ->get(),
        ]);
    }

    public function scheduleCitation(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $signaturePath = $this->citationSignaturePath($this->citationSigner());
        $process = $this->workflow->scheduleHearing(
            $process,
            $this->actor(),
            $request->all()
        );
        $document = $process->documentos()
            ->where('tipo', 'citation')
            ->where('vigente', true)
            ->latest('fecha_generacion')
            ->first();
        $documentData = [
            'citation_template_revision' => DisciplinaryWorkflow::citationTemplateRevision(),
            'citation_has_signature' => $signaturePath !== null,
        ];

        if ($document !== null) {
            $this->documents->replace(
                $process,
                $this->actor(),
                $document,
                'faltas_disciplinarias.pdf.citation',
                ['citationSignaturePath' => $signaturePath],
                $documentData
            );
        } else {
            $this->documents->generate(
                $process,
                $this->actor(),
                'citation',
                'faltas_disciplinarias.pdf.citation',
                ['citationSignaturePath' => $signaturePath],
                $documentData
            );
        }

        return redirect()
            ->route('faltas_disciplinarias.proceso.citation', $process->getKey())
            ->with('success', 'Citación y formulación de cargos guardadas. El documento fue actualizado.');
    }

    public function uploadCitationSignature(Request $request, int $id): RedirectResponse
    {
        $this->readableProcess($id);
        $signer = $this->citationSigner();
        abort_unless($signer && $signer->is($this->actor()), 403);

        $validated = $request->validate([
            'firma' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'firma.required' => 'Selecciona una imagen de tu firma.',
            'firma.image' => 'La firma debe ser una imagen.',
            'firma.mimes' => 'La firma debe ser JPG o PNG.',
            'firma.max' => 'La firma no puede superar los 2 MB.',
        ]);

        $directory = public_path('storage/firmas');
        File::ensureDirectoryExists($directory);
        $existing = is_string($signer->firma) ? str_replace('\\', '/', $signer->firma) : '';
        $filename = null;

        if (str_starts_with($existing, 'storage/firmas/')) {
            $candidate = basename($existing);
            if ($candidate !== '' && $candidate !== '.' && $candidate !== '..') {
                $filename = $candidate;
            }
        }

        $filename ??= $validated['firma']->hashName();
        $contents = @file_get_contents($validated['firma']->getRealPath());

        if ($contents === false || File::put($directory . DIRECTORY_SEPARATOR . $filename, $contents) === false) {
            throw new \RuntimeException('No se pudo guardar la imagen de la firma.');
        }

        $hadSignature = ! empty($signer->firma);
        try {
            $signer->firma = 'storage/firmas/' . $filename;
            $signer->save();
        } catch (Throwable $exception) {
            if (! $hadSignature) {
                File::delete($directory . DIRECTORY_SEPARATOR . $filename);
            }
            throw $exception;
        }

        return back()->with('success', 'Firma reemplazada correctamente. Se utilizará al abrir o descargar la citación.');
    }

    public function notifyCitation(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $this->workflow->recordCitationNotification(
            $process,
            $this->actor(),
            $request->all()
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.citation', $process->getKey())
            ->with('success', 'Notificación de la citación registrada.');
    }

    public function citationAttachment(
        Request $request,
        int $id,
        int $attachmentIndex
    ): Response {
        $process = $this->readableProcess($id);
        $attachments = data_get(
            $process->formulacion_cargos,
            'anexos',
            []
        );

        if (
            !is_array($attachments)
            || !array_key_exists($attachmentIndex, $attachments)
        ) {
            abort(404);
        }

        $attachment = $attachments[$attachmentIndex];
        $relativePath = (string) ($attachment['ruta'] ?? '');
        $root = realpath(Storage::disk('local')->path(
            'anexos_disciplinarios/' . $process->getKey()
        ));
        $path = realpath(Storage::disk('local')->path($relativePath));

        if (
            $relativePath === ''
            || $root === false
            || $path === false
            || !Str::startsWith($path, $root . DIRECTORY_SEPARATOR)
        ) {
            abort(404);
        }

        $filename = basename((string) ($attachment['nombre'] ?? basename($path)));
        $filename = preg_replace('/[\x00-\x1F\x7F"]+/', '_', $filename) ?: 'anexo';
        $contentType = (string) ($attachment['mime'] ?? 'application/octet-stream');

        if ($request->boolean('download')) {
            return response()->download(
                $path,
                $filename,
                ['Content-Type' => $contentType]
            );
        }

        return response()->file($path, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function questionnaire(int $id)
    {
        $process = $this->readableProcess($id);

        if ((int) $process->estado === 2) {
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
                return redirect()
                    ->route('faltas_disciplinarias.proceso.citation', $process->getKey())
                    ->with('error', 'Genera la citación actual con su formulación de cargos antes de preparar las preguntas.');
            }
        }

        $questionnaire = $process->cuestionarios()
            ->with('preguntas')
            ->latest('version')
            ->first();

        if (
            (int) $process->estado === 2
            && DisciplinaryWorkflow::roleCan(
                (int) $this->actor()->role_id,
                'manage'
            )
            && (
                $questionnaire === null
                || (
                    $questionnaire->estado === 'borrador'
                    && $questionnaire->preguntas->isEmpty()
                )
            )
        ) {
            $questionnaire = $this->questionnaires->create(
                $process,
                $this->actor()
            );
        }

        return view('faltas_disciplinarias.workflow.questionnaire', [
            'proceso' => $process,
            'legacyDiagnosis' => $this->legacy->diagnose($process),
            'cuestionario' => $questionnaire,
        ]);
    }

    public function createQuestionnaire(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $this->questionnaires->create($process, $this->actor(), $request->all());

        return redirect()
            ->route('faltas_disciplinarias.proceso.questionnaire', $process->getKey())
            ->with('success', 'Preguntas predeterminadas preparadas para la diligencia.');
    }

    public function addQuestion(Request $request, int $id, int $cuestionarioId): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $questionnaire = $this->questionnaireForProcess($process, $cuestionarioId);
        $this->questionnaires->addQuestion(
            $process,
            $this->actor(),
            $questionnaire,
            $request->all()
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.questionnaire', $process->getKey())
            ->with('success', 'Pregunta preparada para la audiencia.');
    }

    public function updateQuestion(
        Request $request,
        int $id,
        int $cuestionarioId,
        Pregunta $pregunta
    ): RedirectResponse {
        $process = $this->readableProcess($id);
        $questionnaire = $this->questionnaireForProcess($process, $cuestionarioId);
        $this->questionnaires->updateQuestion(
            $process,
            $this->actor(),
            $questionnaire,
            $pregunta,
            $request->all()
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.questionnaire', $process->getKey())
            ->with('success', 'Pregunta actualizada.');
    }

    public function closeQuestionnaire(int $id, int $cuestionarioId): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $questionnaire = $this->questionnaireForProcess($process, $cuestionarioId);
        $questionnaire = $this->questionnaires->close(
            $process,
            $this->actor(),
            $questionnaire
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.hearing', $process->getKey())
            ->with('success', 'Preguntas listas. Ya puedes diligenciar el acta.');
    }

    public function hearing(Request $request, int $id)
    {
        $process = $this->readableProcess($id);

        if (
            (int) $process->estado === 2
            && !$process->documentos()
                ->where('tipo', 'citation')
                ->where('vigente', true)
                ->exists()
        ) {
            return redirect()
                ->route('faltas_disciplinarias.proceso.citation', $process->getKey())
                ->with('error', 'Genera la citación antes de preparar el acta.');
        }

        $questionnaire = $this->questionnaires->latestClosed($process);
        $preparedSnapshot = $questionnaire
            ? $this->questionnaires->snapshot($process, $questionnaire)
            : [];
        $discharge = $process->descargoDetalles;
        $snapshot = $discharge?->preguntas_snapshot
            ?: $preparedSnapshot;
        $employee = Empleado::query()
            ->with('detalle')
            ->where('codigo', $process->numero_documento_trabajador)
            ->first();
        $editingFinal = $request->boolean('editar')
            && (int) $process->estado === 3
            && $discharge?->estado === 'finalizado';

        return view('faltas_disciplinarias.workflow.hearing', [
            'proceso' => $process,
            'legacyDiagnosis' => $this->legacy->diagnose($process),
            'cuestionario' => $questionnaire,
            'preguntas_snapshot' => $snapshot,
            'descargo' => $discharge,
            'empleado' => $employee,
            'editingFinal' => $editingFinal,
            'documentos' => $process->documentos()
                ->where('tipo', 'disciplinary_hearing')
                ->where('vigente', true)
                ->orderByDesc('fecha_generacion')
                ->get(),
        ]);
    }

    public function saveHearingDraft(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $this->hearings->saveDraft($process, $this->actor(), $request->all());

        return redirect()
            ->route('faltas_disciplinarias.proceso.hearing', $process->getKey())
            ->with('success', 'Borrador del acta guardado.');
    }

    public function finalizeHearing(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $result = $this->hearings->finalize(
            $process,
            $this->actor(),
            $request->all()
        );
        $updatedProcess = $result['process'];
        $discharge = $result['discharge'];
        $document = $this->documents->generate(
            $updatedProcess,
            $this->actor(),
            'disciplinary_hearing',
            'faltas_disciplinarias.pdf.disciplinary_hearing',
            [
                'descargo' => $discharge,
                'preguntas_snapshot' => $discharge->preguntas_snapshot,
            ],
            [
                'descargo_id' => $discharge->getKey(),
                'descargo_version' => $discharge->version,
            ]
        );
        $this->hearings->attachDocument(
            $updatedProcess,
            $this->actor(),
            $discharge,
            $document
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.hearing', $updatedProcess->getKey())
            ->with('success', 'Acta finalizada con sus preguntas, respuestas y PDF. El proceso pasó a decisión.');
    }

    public function updateHearing(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $discharge = $this->hearings->updateFinalized(
            $process,
            $this->actor(),
            $request->all()
        );
        $document = $process->documentos()
            ->where('tipo', 'disciplinary_hearing')
            ->where('vigente', true)
            ->latest('fecha_generacion')
            ->first();

        if ($document !== null) {
            $this->documents->replace(
                $process,
                $this->actor(),
                $document,
                'faltas_disciplinarias.pdf.disciplinary_hearing',
                [
                    'descargo' => $discharge,
                    'preguntas_snapshot' => $discharge->preguntas_snapshot,
                ],
                [
                    'descargo_id' => $discharge->getKey(),
                    'descargo_version' => $discharge->version,
                ]
            );
        } else {
            $document = $this->documents->generate(
                $process,
                $this->actor(),
                'disciplinary_hearing',
                'faltas_disciplinarias.pdf.disciplinary_hearing',
                [
                    'descargo' => $discharge,
                    'preguntas_snapshot' => $discharge->preguntas_snapshot,
                ],
                [
                    'descargo_id' => $discharge->getKey(),
                    'descargo_version' => $discharge->version,
                ]
            );
            $this->hearings->attachDocument(
                $process,
                $this->actor(),
                $discharge,
                $document
            );
        }

        return redirect()
            ->route('faltas_disciplinarias.proceso.hearing', $process->getKey())
            ->with('success', 'Acta actualizada. El documento vigente se reemplazó sin crear una versión nueva.');
    }

    public function decision(Request $request, int $id)
    {
        $process = $this->readableProcess($id);

        if ((int) $process->estado === 1) {
            return redirect()
                ->route('faltas_disciplinarias.proceso.citation', $process->getKey())
                ->with('error', 'Completa la citación y los descargos antes de tomar una decisión.');
        }

        if ((int) $process->estado === 2) {
            return redirect()
                ->route('faltas_disciplinarias.proceso.hearing', $process->getKey())
                ->with('error', 'Finaliza el acta de descargos antes de tomar una decisión.');
        }

        $editingDecision = $request->boolean('editar')
            && (int) $process->estado === 4
            && DisciplinaryWorkflow::roleCan(
                (int) $this->actor()->role_id,
                'deactivate'
            );

        return view('faltas_disciplinarias.workflow.decision', [
            'proceso' => $process,
            'legacyDiagnosis' => $this->legacy->diagnose($process),
            'decisionDefinitions' => DisciplinaryWorkflow::decisionDefinitions(),
            'appealDefinitions' => DisciplinaryWorkflow::appealResolutionDefinitions(),
            'editingDecision' => $editingDecision,
            'decisionDocuments' => $process->documentos()
                ->where('tipo', 'first_decision')
                ->where('vigente', true)
                ->latest('fecha_generacion')
                ->get(),
            'appealDocuments' => $process->documentos()
                ->where('tipo', 'appeal_receipt')
                ->where('vigente', true)
                ->latest('fecha_generacion')
                ->get(),
            'finalDocuments' => $process->documentos()
                ->where('tipo', 'final_decision')
                ->where('vigente', true)
                ->latest('fecha_generacion')
                ->get(),
        ]);
    }

    public function storeDecision(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $process = $this->workflow->recordDecision(
            $process,
            $this->actor(),
            $request->all()
        );

        $this->documents->generate(
            $process,
            $this->actor(),
            'first_decision',
            'faltas_disciplinarias.pdf.first_decision',
            [],
            [
                'decision_principal' => $process->decision_principal,
                'estado' => $process->estado,
            ]
        );

        if ((int) $process->estado === 6) {
            $this->documents->generate(
                $process,
                $this->actor(),
                'final_decision',
                'faltas_disciplinarias.pdf.final_decision',
                [],
                [
                    'resultado_final' => $process->resultado_final,
                    'cierre_inmediato' => true,
                ]
            );
        }

        $message = (int) $process->estado === 6
            ? 'Decisión registrada. El proceso quedó finalizado.'
            : 'Primera decisión registrada. El proceso quedó pendiente de apelación.';

        return redirect()
            ->route('faltas_disciplinarias.proceso.decision', $process->getKey())
            ->with('success', $message);
    }

    public function updateDecision(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $process = $this->workflow->updateFirstDecision(
            $process,
            $this->actor(),
            $request->all()
        );
        $document = $process->documentos()
            ->where('tipo', 'first_decision')
            ->where('vigente', true)
            ->latest('fecha_generacion')
            ->first();

        if ($document !== null) {
            $this->documents->replace(
                $process,
                $this->actor(),
                $document,
                'faltas_disciplinarias.pdf.first_decision',
                [],
                [
                    'decision_principal' => $process->decision_principal,
                    'estado' => $process->estado,
                ]
            );
        } else {
            $this->documents->generate(
                $process,
                $this->actor(),
                'first_decision',
                'faltas_disciplinarias.pdf.first_decision',
                [],
                [
                    'decision_principal' => $process->decision_principal,
                    'estado' => $process->estado,
                ]
            );
        }

        return redirect()
            ->route('faltas_disciplinarias.proceso.decision', $process->getKey())
            ->with('success', 'Primera decisión actualizada y documento reemplazado sin crear una versión nueva.');
    }

    public function confirmNoAppeal(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $process = $this->workflow->confirmNoAppeal(
            $process,
            $this->actor(),
            $request->all()
        );

        $this->documents->generate(
            $process,
            $this->actor(),
            'final_decision',
            'faltas_disciplinarias.pdf.final_decision',
            [],
            [
                'resultado_final' => $process->resultado_final,
                'apelacion' => false,
            ]
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.decision', $process->getKey())
            ->with('success', 'No apelación confirmada. El proceso quedó finalizado.');
    }

    public function storeAppeal(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $result = $this->workflow->recordAppeal(
            $process,
            $this->actor(),
            $request->all()
        );
        $process = $result['process'];
        $attachment = $result['attachment'];

        $this->documents->generate(
            $process,
            $this->actor(),
            'appeal_receipt',
            'faltas_disciplinarias.pdf.appeal_receipt',
            [
                'appeal_attachment' => $attachment,
            ],
            [
                'fecha_apelacion' => $process->fecha_apelacion,
                'appeal_attachment' => $attachment,
            ]
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.decision', $process->getKey())
            ->with('success', 'Apelación registrada y acuse generado.');
    }

    public function appealAttachment(Request $request, int $id): Response
    {
        $process = $this->readableProcess($id);
        $document = $process->documentos()
            ->where('tipo', 'appeal_receipt')
            ->where('vigente', true)
            ->latest('fecha_generacion')
            ->first();
        $attachment = $document
            ? data_get($document->metadata, 'appeal_attachment')
            : null;

        if (!is_array($attachment)) {
            abort(404);
        }

        $relativePath = (string) ($attachment['ruta'] ?? '');
        $root = realpath(Storage::disk('local')->path(
            'anexos_apelacion/' . $process->getKey()
        ));
        $path = realpath(Storage::disk('local')->path($relativePath));

        if (
            $relativePath === ''
            || $root === false
            || $path === false
            || !Str::startsWith($path, $root . DIRECTORY_SEPARATOR)
        ) {
            abort(404);
        }

        $filename = basename((string) ($attachment['nombre'] ?? basename($path)));
        $filename = preg_replace('/[\x00-\x1F\x7F"]+/', '_', $filename) ?: 'apelacion';
        $contentType = (string) ($attachment['mime'] ?? 'application/octet-stream');

        if ($request->boolean('download')) {
            return response()->download(
                $path,
                $filename,
                ['Content-Type' => $contentType]
            );
        }

        return response()->file($path, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function resolveAppeal(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $process = $this->workflow->resolveAppeal(
            $process,
            $this->actor(),
            $request->all()
        );

        $this->documents->generate(
            $process,
            $this->actor(),
            'final_decision',
            'faltas_disciplinarias.pdf.final_decision',
            [],
            [
                'resultado_final' => $process->resultado_final,
                'apelacion' => true,
            ]
        );

        return redirect()
            ->route('faltas_disciplinarias.proceso.decision', $process->getKey())
            ->with('success', 'Respuesta registrada. El proceso quedó finalizado.');
    }

    public function normalizeLegacy(Request $request, int $id): RedirectResponse
    {
        $process = $this->readableProcess($id);
        $this->legacy->normalize($process, $this->actor(), $request->all());

        return redirect()
            ->route('faltas_disciplinarias.proceso.index', $process->getKey())
            ->with('success', 'Registro histórico normalizado. La transición quedó registrada.');
    }

    public function document(Request $request, DocumentoDisciplinario $document): Response
    {
        $this->guardEnabled();

        if (!DisciplinaryWorkflow::roleCan((int) $this->actor()->role_id, 'documents')) {
            abort(403);
        }

        abort_if($document->estado === 'eliminado', 404);

        $configuration = DisciplinaryWorkflow::documentConfiguration();
        $root = realpath(storage_path((string) $configuration['storage_directory']));
        $path = realpath(storage_path($document->ruta));

        if (
            $root === false
            || $path === false
            || !Str::startsWith($path, $root . DIRECTORY_SEPARATOR)
        ) {
            abort(404);
        }

        if ($document->tipo === 'citation') {
            $signaturePath = $this->citationSignaturePath($this->citationSigner());
            $contents = $this->documents->renderCitationCopy($document, $signaturePath);
            $disposition = $request->boolean('download')
                ? ResponseHeaderBag::DISPOSITION_ATTACHMENT
                : ResponseHeaderBag::DISPOSITION_INLINE;
            $filename = $document->nombre_original ?: basename($path);
            $fallback = Str::ascii($filename);
            $headers = new ResponseHeaderBag();

            return response($contents, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $headers->makeDisposition(
                    $disposition,
                    $filename,
                    $fallback
                ),
                'Cache-Control' => 'private, no-store',
            ]);
        }

        if ($request->boolean('download')) {
            return response()->download(
                $path,
                $document->nombre_original ?: basename($path),
                ['Content-Type' => 'application/pdf']
            );
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($document->nombre_original ?: basename($path)) . '"',
        ]);
    }

    private function readableProcess(int $id): FaltaDisciplinaria
    {
        $this->guardEnabled();

        if (!DisciplinaryWorkflow::roleCan((int) $this->actor()->role_id, 'view')) {
            abort(403);
        }

        return FaltaDisciplinaria::query()
            ->with(['descargoDetalles', 'documentos'])
            ->findOrFail($id);
    }

    private function citationSigner(): ?User
    {
        $users = User::query()
            ->select(['id', 'name', 'cedula', 'firma'])
            ->get()
            ->filter(static function (User $user): bool {
                $name = Str::upper(Str::squish((string) $user->name));
                $name = strtr($name, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']);
                $cedula = preg_replace('/\D+/', '', (string) $user->cedula);

                return $cedula === '1104124627'
                    || $name === 'NANCY ELENA ROMERO NARVAEZ';
            })
            ->values();

        return $users->count() === 1
            ? $users->first()
            : null;
    }

    private function citationSignaturePath(?User $signer): ?string
    {
        if (!$signer || !$signer->firma) {
            return null;
        }

        $root = realpath(public_path('storage/firmas'));
        $path = realpath(public_path($signer->firma));

        return $root !== false && $path !== false && is_file($path)
            && Str::startsWith($path, $root . DIRECTORY_SEPARATOR)
            ? $path
            : null;
    }

    private function questionnaireForProcess(
        FaltaDisciplinaria $process,
        int $questionnaireId
    ): Cuestionario {
        return Cuestionario::query()
            ->with('preguntas')
            ->where('falta_disciplinaria_id', $process->getKey())
            ->findOrFail($questionnaireId);
    }

    private function actor(): User
    {
        $user = request()->user();

        if (!$user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function guardEnabled(): void
    {
        abort_unless(DisciplinaryWorkflow::enabled(), 404);
    }
}
