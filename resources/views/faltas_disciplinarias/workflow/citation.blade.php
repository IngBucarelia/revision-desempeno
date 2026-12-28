@php
    $stateLabel = \App\Support\DisciplinaryWorkflow::stateLabels()[(int) $proceso->estado] ?? 'Desconocido';
    $currentDocument = $documentos->firstWhere('vigente', true);
    $state = (int) $proceso->estado;
    $roleId = (int) (auth()->user()->role_id ?? 0);
    $canEditCitation = \App\Support\DisciplinaryWorkflow::roleCan($roleId, 'manage')
        && (
            in_array($state, [1, 2], true)
            || (
                in_array($state, [3, 4, 5], true)
                && \App\Support\DisciplinaryWorkflow::roleCan($roleId, 'deactivate')
            )
        );
    $chargeData = $proceso->formulacion_cargos ?? [];
    $citationAttachments = array_filter(
        is_array($chargeData['anexos'] ?? null) ? $chargeData['anexos'] : [],
        static function (array $attachment): bool {
            $extension = strtolower(pathinfo(
                (string) ($attachment['ruta'] ?? ''),
                PATHINFO_EXTENSION
            ));

            return $extension === 'pdf'
                || strtolower((string) ($attachment['mime'] ?? '')) === 'application/pdf';
        }
    );
    $currentDocumentUsesLatestTemplate = $currentDocument
        && \App\Support\DisciplinaryWorkflow::usesCurrentCitationTemplate(
            $currentDocument->metadata
        );
    $notificationHistory = is_array($chargeData['notificaciones'] ?? null)
        ? $chargeData['notificaciones']
        : [];

    if ($notificationHistory === [] && $proceso->fecha_envio_aviso) {
        $notificationHistory[] = [
            'fecha' => \Illuminate\Support\Carbon::parse($proceso->fecha_envio_aviso)->toDateString(),
            'medio' => $proceso->medio_notificacion_citacion ?: 'No registrado',
            'observaciones' => 'Registro previo al historial detallado.',
            'registrado_por' => 'Usuario del sistema',
        ];
    }
@endphp

<x-app-layout title="Citación y formulación de cargos | Faltas Disciplinarias" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/disciplinary-workflow.css') }}?v={{ filemtime(public_path('css/disciplinary-workflow.css')) }}">
    @endpush

    <x-appbar section="Procesos Disciplinarios" title="Citación y Formulación de Cargos" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page workflow-process-page">
            <section class="workflow-process-card">
                <div class="workflow-process-heading">
                    <div>
                        <h1>{{ $proceso->nombre_trabajador }}</h1>
                        <p class="workflow-process-meta">
                            Documento {{ $proceso->numero_documento_trabajador }}
                            · Código {{ $proceso->codigo }}
                            · {{ $stateLabel }}
                        </p>
                    </div>
                    <span class="table-pill table-pill--sky">{{ $stateLabel }}</span>
                </div>

                @include('faltas_disciplinarias.workflow.steps', [
                    'proceso' => $proceso,
                    'active' => 'citation',
                ])
            </section>

            @include('faltas_disciplinarias.workflow.legacy_notice', [
                'proceso' => $proceso,
                'legacyDiagnosis' => $legacyDiagnosis,
            ])

            @if (session('success'))
                <div class="workflow-alert" style="border-color: #86efac; color: #166534; background: #f0fdf4;" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="workflow-alert" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="workflow-alert" role="alert">
                    <strong>Revisa la información:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="workflow-stage-card">
                <h2>1. Programar citación y formular cargos</h2>
                @if ($currentDocument)
                    <div class="import-guide" style="margin: 0.75rem 0 1rem; color: #166534; background: #f0fdf4; border-color: #86efac;">
                        <div style="width: 100%;">
                            <strong>La citación está guardada.</strong>
                            <span>
                                Existe un único documento vigente. Al editar y guardar, se actualizará ese mismo PDF.
                            </span>
                            <span style="display: block; margin-top: 0.25rem;">
                                {{ $currentDocumentUsesLatestTemplate
                                    ? ($proceso->fecha_envio_aviso
                                        ? 'Notificación registrada.'
                                        : 'La notificación está pendiente, pero puedes continuar al paso 2.')
                                    : 'Guarda los datos una vez para actualizar el documento al formato vigente.' }}
                            </span>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                            @if ($canEditCitation)
                                <button
                                    type="button"
                                    class="corp-btn corp-btn--secondary"
                                    data-citation-edit-toggle
                                    aria-expanded="false"
                                    aria-controls="citation-edit-panel"
                                >
                                    Editar citación
                                </button>
                            @endif
                            @if ($currentDocumentUsesLatestTemplate)
                                <a
                                    href="{{ route('faltas_disciplinarias.proceso.questionnaire', $proceso->id) }}"
                                    class="corp-btn corp-btn--primary"
                                >
                                    Preparar preguntas · Paso 2
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <p>Define cuándo y dónde se realizará la diligencia y redacta los cargos que se anexarán a la citación.</p>
                @endif

                @if ($canEditCitation)
                    <div id="citation-edit-panel" @if ($currentDocument) hidden @endif>
                    <form
                        method="POST"
                        action="{{ route('faltas_disciplinarias.proceso.citation.schedule', $proceso->id) }}"
                        enctype="multipart/form-data"
                    >
                        @csrf

                        <div class="workflow-form-grid">
                            <div class="corp-field">
                                <label for="citation-date" class="corp-label">Fecha de citación <span aria-hidden="true">*</span></label>
                                <input
                                    id="citation-date"
                                    type="date"
                                    name="fecha_citacion"
                                    class="corp-input"
                                    value="{{ old('fecha_citacion', $proceso->fecha_citacion) }}"
                                    required
                                >
                            </div>

                            <div class="corp-field">
                                <label for="citation-time" class="corp-label">Hora <span aria-hidden="true">*</span></label>
                                <input
                                    id="citation-time"
                                    type="time"
                                    name="hora_citacion"
                                    class="corp-input"
                                    value="{{ old('hora_citacion', $proceso->hora_citacion ? substr((string) $proceso->hora_citacion, 0, 5) : '') }}"
                                    required
                                >
                            </div>

                            <div class="corp-field is-wide">
                                <label for="citation-place" class="corp-label">Lugar <span aria-hidden="true">*</span></label>
                                <input
                                    id="citation-place"
                                    type="text"
                                    name="lugar_citacion"
                                    class="corp-input"
                                    value="{{ old('lugar_citacion', $proceso->lugar_citacion ?: 'Sala de Gestión Humana') }}"
                                    required
                                >
                            </div>

                            <div class="corp-field">
                                <label for="citation-channel" class="corp-label">Medio de notificación <span aria-hidden="true">*</span></label>
                                <select id="citation-channel" name="medio_notificacion_citacion" class="corp-select" required>
                                    <option value="" disabled @selected(!old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion))>Seleccione</option>
                                    <option value="Correo electrónico" @selected(old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion) === 'Correo electrónico')>Correo electrónico</option>
                                    <option value="Notificación física" @selected(old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion) === 'Notificación física')>Notificación física</option>
                                    <option value="WhatsApp" @selected(old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion) === 'WhatsApp')>WhatsApp</option>
                                    <option value="Otro" @selected(old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion) === 'Otro')>Otro</option>
                                </select>
                            </div>

                            <div class="corp-field is-wide">
                                <label for="citation-facts" class="corp-label">Hechos objeto de cargos <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="citation-facts"
                                    name="descripcion_falta"
                                    class="corp-input"
                                    rows="6"
                                    required
                                >{{ old('descripcion_falta', $proceso->descripcion_falta) }}</textarea>
                                <p class="corp-hint">Escribe un hecho por párrafo o línea; el PDF los numerará automáticamente.</p>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="citation-preliminary-conclusion" class="corp-label">Conclusión preliminar <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="citation-preliminary-conclusion"
                                    name="conclusion_preliminar"
                                    class="corp-input"
                                    rows="4"
                                    required
                                >{{ old('conclusion_preliminar', $chargeData['conclusion_preliminar'] ?? '') }}</textarea>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="citation-laws" class="corp-label">Normas y artículos presuntamente incumplidos <span aria-hidden="true">*</span></label>
                                <textarea
                                    id="citation-laws"
                                    name="fundamentos_normativos"
                                    class="corp-input"
                                    rows="5"
                                    required
                                    placeholder="Ejemplo: Código Sustantivo del Trabajo, artículos 58 y 60; Reglamento Interno de Trabajo, artículos 73, 75, 77 y 79."
                                >{{ old('fundamentos_normativos', $chargeData['fundamentos_normativos'] ?? '') }}</textarea>
                                <p class="corp-hint">Se diligencia manualmente por ahora; la selección automática según la clase de falta se hará más adelante.</p>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="citation-contract" class="corp-label">Cláusulas del contrato, perfil o compromisos</label>
                                <textarea
                                    id="citation-contract"
                                    name="clausulas_contractuales"
                                    class="corp-input"
                                    rows="4"
                                >{{ old('clausulas_contractuales', $chargeData['clausulas_contractuales'] ?? '') }}</textarea>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="citation-evidence" class="corp-label">Pruebas y soportes anexos</label>
                                <textarea
                                    id="citation-evidence"
                                    name="evidencias_adicionales"
                                    class="corp-input"
                                    rows="4"
                                >{{ old('evidencias_adicionales', $proceso->evidencias_adicionales) }}</textarea>
                                <p class="corp-hint">Describe informes, fotografías, registros, testimonios u otros soportes que acompañan el caso.</p>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="citation-attachments" class="corp-label">Archivos anexos</label>
                                <input
                                    id="citation-attachments"
                                    type="file"
                                    name="anexos_citacion[]"
                                    class="corp-input"
                                    multiple
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt"
                                >
                                <p class="corp-hint">
                                    Puedes adjuntar hasta 10 archivos por carga: PDF, imágenes JPG/PNG, Word, Excel o TXT. Máximo 10 MB por archivo.
                                </p>
                            </div>
                            <div class="corp-field is-wide">
                                <label for="citation-comments" class="corp-label">Observaciones internas de Gestión Humana</label>
                                <textarea
                                    id="citation-comments"
                                    name="comentarios_gestion_humana"
                                    class="corp-input"
                                    rows="3"
                                >{{ old('comentarios_gestion_humana', $proceso->comentarios_gestion_humana) }}</textarea>
                                <p class="corp-hint">Estas notas sirven para el seguimiento interno y no se imprimen como cargo.</p>
                            </div>
                            @if ($proceso->fecha_envio_aviso)
                                <div class="corp-field is-wide">
                                    <label for="citation-reschedule-reason" class="corp-label">Motivo de reprogramación</label>
                                    <textarea
                                        id="citation-reschedule-reason"
                                        name="motivo_reprogramacion"
                                        class="corp-input"
                                        rows="3"
                                        placeholder="Explica por qué se cambia la fecha, hora o lugar después de la notificación."
                                    >{{ old('motivo_reprogramacion') }}</textarea>
                                    <p class="corp-hint">Solo es obligatorio si cambias la fecha, la hora o el lugar. Al guardar, se actualizará el mismo documento.</p>
                                </div>
                            @endif
                        </div>

                        <div class="workflow-actions">
                            <button type="submit" class="corp-btn corp-btn--primary">
                                {{ $currentDocument ? 'Guardar cambios' : 'Guardar y generar citación' }}
                            </button>
                        </div>
                    </form>
                    </div>
                @else
                    <div class="workflow-form-grid">
                        <div class="corp-field">
                            <span class="corp-label">Fecha</span>
                            <div class="corp-input">
                                {{ $proceso->fecha_citacion ? \Illuminate\Support\Carbon::parse($proceso->fecha_citacion)->format('d/m/Y') : '—' }}
                            </div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Hora</span>
                            <div class="corp-input">{{ $proceso->hora_citacion ? substr((string) $proceso->hora_citacion, 0, 5) : '—' }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Lugar</span>
                            <div class="corp-input">{{ $proceso->lugar_citacion ?: '—' }}</div>
                        </div>
                        <div class="corp-field">
                            <span class="corp-label">Medio</span>
                            <div class="corp-input">{{ $proceso->medio_notificacion_citacion ?: '—' }}</div>
                        </div>
                    </div>
                @endif

                @if ($citationAttachments !== [])
                    <div style="margin-top: 1rem;">
                        <h3 style="margin-bottom: 0.6rem; color: #164b2c; font-size: 1rem;">Anexos PDF cargados</h3>
                        <div class="workflow-documents">
                            @foreach ($citationAttachments as $attachmentIndex => $attachment)
                                <article class="workflow-document">
                                    <div class="workflow-attachment-summary">
                                        <div>
                                            <strong>{{ $attachment['nombre'] ?? 'Archivo adjunto' }}</strong>
                                            <p style="margin: 0.2rem 0 0; color: #64748b;">
                                                {{ number_format(((int) ($attachment['tamano'] ?? 0)) / 1048576, 2) }} MB
                                                · {{ $attachment['mime'] ?? 'Archivo' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="workflow-icon-actions">
                                        <a
                                            href="{{ route('faltas_disciplinarias.proceso.citation.attachments.show', [$proceso->id, $attachmentIndex]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="workflow-icon-button"
                                            title="Abrir anexo"
                                            data-tooltip="Abrir anexo"
                                            aria-label="Abrir anexo {{ $attachment['nombre'] ?? '' }}"
                                        >
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path>
                                                <circle cx="12" cy="12" r="2.7"></circle>
                                            </svg>
                                        </a>
                                        <a
                                            href="{{ route('faltas_disciplinarias.proceso.citation.attachments.show', [$proceso->id, $attachmentIndex, 'download' => 1]) }}"
                                            class="workflow-icon-button"
                                            title="Descargar anexo"
                                            data-tooltip="Descargar anexo"
                                            aria-label="Descargar anexo {{ $attachment['nombre'] ?? '' }}"
                                        >
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M12 3v12"></path>
                                                <path d="m7.5 10.5 4.5 4.5 4.5-4.5"></path>
                                                <path d="M4 20h16"></path>
                                            </svg>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($notificationHistory !== [])
                    <div class="workflow-actions" style="justify-content: flex-start; margin-top: 0.9rem;">
                        <button
                            type="button"
                            id="open-notification-history"
                            class="corp-btn corp-btn--secondary"
                        >
                            Ver historial de notificaciones ({{ count($notificationHistory) }})
                        </button>
                    </div>
                @endif
            </section>

            @if ((int) $proceso->estado === 2)
                <section class="workflow-stage-card">
                    <h2>Registro de notificación</h2>
                    <p>Registra cuándo y por qué medio se entregó la citación. Este dato queda en el historial y en el acta.</p>

                    @if ($currentDocument && $currentDocumentUsesLatestTemplate)
                        <form
                            method="POST"
                            action="{{ route('faltas_disciplinarias.proceso.citation.notify', $proceso->id) }}"
                            style="margin-top: 1rem;"
                        >
                            @csrf
                            <div class="workflow-form-grid">
                                <div class="corp-field">
                                    <label for="citation-notified-at" class="corp-label">Fecha de notificación <span aria-hidden="true">*</span></label>
                                    <input
                                        id="citation-notified-at"
                                        type="date"
                                        name="fecha_envio_aviso"
                                        class="corp-input"
                                        value="{{ old('fecha_envio_aviso', now()->format('Y-m-d')) }}"
                                        required
                                    >
                                </div>
                                <div class="corp-field">
                                    <label for="citation-notified-channel" class="corp-label">Medio <span aria-hidden="true">*</span></label>
                                    <select
                                        id="citation-notified-channel"
                                        name="medio_notificacion_citacion"
                                        class="corp-select"
                                        required
                                    >
                                        <option value="" disabled @selected(!old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion))>Seleccione</option>
                                        @foreach (['Notificación física', 'Correo electrónico', 'WhatsApp', 'Teléfono', 'Otro'] as $notificationChannel)
                                            <option
                                                value="{{ $notificationChannel }}"
                                                @selected(old('medio_notificacion_citacion', $proceso->medio_notificacion_citacion) === $notificationChannel)
                                            >{{ $notificationChannel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="corp-field is-wide">
                                    <label for="citation-notified-comments" class="corp-label">Observaciones</label>
                                    <textarea
                                        id="citation-notified-comments"
                                        name="comentarios"
                                        class="corp-input"
                                        rows="2"
                                    >{{ old('comentarios') }}</textarea>
                                </div>
                            </div>
                            <div class="workflow-actions">
                                <button type="submit" class="corp-btn corp-btn--secondary">Registrar notificación</button>
                            </div>
                        </form>
                    @else
                        <p class="corp-hint">Guarda la citación antes de registrar su entrega.</p>
                    @endif
                </section>
            @endif

            <section class="workflow-stage-card">
                <h2>Documento de citación y formulación de cargos</h2>

                <div style="margin: 1rem 0;">
                    <strong>Firma de Nancy Elena Romero Narvaez</strong>
                    @if (!$citationSigner)
                        <p class="corp-hint">No se pudo identificar un usuario único para la firmante. Revisa su registro de usuario.</p>
                    @elseif ($citationSignaturePath)
                        <div style="margin-top: 0.5rem;">
                            <img src="{{ asset($citationSigner->firma) }}" alt="Firma registrada de Nancy Elena Romero Narvaez" style="max-width: 180px; max-height: 80px;">
                        </div>
                        @if ($currentDocument)
                            <p class="corp-hint">La firma se incorpora al abrir o descargar la citación, sin modificar el documento guardado ni la notificación.</p>
                        @endif
                        @if ($citationSigner->is(auth()->user()))
                            <form method="POST" action="{{ route('faltas_disciplinarias.proceso.citation.signature', $proceso->id) }}" enctype="multipart/form-data" style="margin-top: 0.75rem;">
                                @csrf
                                <label for="citation-signature" class="corp-label">Cambiar firma (JPG o PNG, máximo 2 MB)</label>
                                <input id="citation-signature" type="file" name="firma" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                                <button type="submit" class="corp-btn corp-btn--secondary">Reemplazar firma</button>
                            </form>
                        @endif
                    @elseif ($citationSigner->is(auth()->user()))
                        <p class="corp-hint">No tienes una firma disponible. Cárgala para utilizarla en los documentos del sistema.</p>
                        <form method="POST" action="{{ route('faltas_disciplinarias.proceso.citation.signature', $proceso->id) }}" enctype="multipart/form-data">
                            @csrf
                            <label for="citation-signature" class="corp-label">Imagen de la firma (JPG o PNG, máximo 2 MB)</label>
                            <input id="citation-signature" type="file" name="firma" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                            <button type="submit" class="corp-btn corp-btn--secondary">Cargar firma</button>
                        </form>
                    @else
                        <p class="corp-hint">La firmante no tiene una firma disponible. Debe ingresar con su usuario y cargarla en este apartado.</p>
                    @endif
                </div>

                <div class="workflow-documents">
                    @forelse ($documentos as $documento)
                        <article class="workflow-document">
                            <div>
                                <strong>Citación y formulación de cargos</strong>
                                <p style="margin: 0.2rem 0 0; color: #64748b;">
                                    {{ $documento->fecha_generacion?->format('d/m/Y H:i') }}
                                    · Documento vigente
                                </p>
                            </div>
                            <div class="workflow-icon-actions">
                                @if ($canEditCitation)
                                    <button
                                        type="button"
                                        class="workflow-icon-button"
                                        data-citation-edit-toggle
                                        aria-expanded="false"
                                        aria-controls="citation-edit-panel"
                                        title="Editar citación"
                                        data-tooltip="Editar citación"
                                        aria-label="Editar citación y formulación de cargos"
                                    >
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m4 20 4.5-1 10-10-3.5-3.5-10 10z"></path>
                                            <path d="m13.5 7 3.5 3.5M4 20l1-4.5"></path>
                                        </svg>
                                    </button>
                                @endif
                                <a
                                    href="{{ route('documentos_disciplinarios.show', $documento) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="workflow-icon-button"
                                    title="Ver documento"
                                    data-tooltip="Ver documento"
                                    aria-label="Ver documento de citación"
                                >
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path>
                                        <circle cx="12" cy="12" r="2.7"></circle>
                                    </svg>
                                </a>
                                <a
                                    href="{{ route('documentos_disciplinarios.show', ['document' => $documento, 'download' => 1]) }}"
                                    class="workflow-icon-button"
                                    title="Descargar documento"
                                    data-tooltip="Descargar documento"
                                    aria-label="Descargar documento de citación"
                                >
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 3v12"></path>
                                        <path d="m7.5 10.5 4.5 4.5 4.5-4.5"></path>
                                        <path d="M4 20h16"></path>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @empty
                        <p class="corp-hint">Aún no existe el documento de citación.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <dialog id="citation-notification-history" class="workflow-modal">
        <div class="workflow-modal-card">
            <div class="workflow-modal-heading">
                <div>
                    <h2>Historial de notificaciones</h2>
                    <p>Registro de cada entrega o intento de notificación de la citación.</p>
                </div>
                <button
                    type="button"
                    id="close-notification-history"
                    class="workflow-icon-button"
                    aria-label="Cerrar historial"
                    title="Cerrar"
                    data-tooltip="Cerrar"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18"></path>
                    </svg>
                </button>
            </div>

            <div class="workflow-notification-history">
                @forelse (array_reverse($notificationHistory) as $notification)
                    <article class="workflow-notification-item">
                        <div class="workflow-process-heading">
                            <strong>
                                {{ isset($notification['fecha'])
                                    ? \Illuminate\Support\Carbon::parse($notification['fecha'])->format('d/m/Y')
                                    : 'Fecha no registrada' }}
                            </strong>
                            <span class="table-pill table-pill--sky">
                                {{ $notification['medio'] ?? 'Medio no registrado' }}
                            </span>
                        </div>
                        <p>{{ $notification['observaciones'] ?? 'Sin observaciones.' }}</p>
                        <small>
                            Registrado por {{ $notification['registrado_por'] ?? 'Usuario del sistema' }}
                            @if (!empty($notification['registrado_at']))
                                · {{ \Illuminate\Support\Carbon::parse($notification['registrado_at'])->format('d/m/Y H:i') }}
                            @endif
                        </small>
                    </article>
                @empty
                    <p class="corp-hint">Aún no existen notificaciones registradas.</p>
                @endforelse
            </div>
        </div>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const buttons = document.querySelectorAll('[data-citation-edit-toggle]');
                const panel = document.getElementById('citation-edit-panel');

                if (buttons.length && panel) {
                    buttons.forEach((button) => button.addEventListener('click', () => {
                        const willOpen = panel.hidden;
                        panel.hidden = !willOpen;
                        buttons.forEach((toggle) => {
                            toggle.setAttribute('aria-expanded', String(willOpen));
                            toggle.textContent.trim() && (toggle.textContent = willOpen ? 'Cerrar edición' : 'Editar citación');
                        });

                        const label = willOpen ? 'Cerrar edición' : 'Editar citación';
                        button.setAttribute('aria-label', label);
                        button.setAttribute('title', label);

                        if (willOpen) {
                            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }));
                }

                const historyButton = document.getElementById('open-notification-history');
                const historyModal = document.getElementById('citation-notification-history');
                const closeHistoryButton = document.getElementById('close-notification-history');

                if (historyButton && historyModal) {
                    historyButton.addEventListener('click', () => historyModal.showModal());
                    closeHistoryButton?.addEventListener('click', () => historyModal.close());
                    historyModal.addEventListener('click', (event) => {
                        if (event.target === historyModal) historyModal.close();
                    });
                }
            });
        </script>
    @endpush
</x-app-layout>
