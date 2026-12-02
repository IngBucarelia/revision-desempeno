<x-app-layout>
    <x-appbar />

    <div class="contenedor-principal">
        <x-sidebar />
        <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">
        <div class="container my-4" style="max-width: 900px;">
            <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">

            {{-- TÍTULO --}}
            <div class="mb-4">
                <h4 class="fw-bold">
                    Responder Cuestionario – {{ $cuestionario->titulo }}
                </h4>
                <hr>
            </div>

            {{-- INFORMACIÓN DE LA FALTA --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light fw-bold">
                    Información de la Falta Disciplinaria
                </div>

                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <span class="label">Código</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->codigo ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="col-md-4">
                            <span class="label">Empleado</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->nombre_trabajador ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="col-md-4">
                            <span class="label">Documento</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->numero_documento_trabajador ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-6">
                            <span class="label">Fecha de la Falta</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->fecha_falta ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <span class="label">Tipo de Falta</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->tipo_falta ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <span class="label">Descripción de la Falta</span>
                        <div class="value text-muted">
                            {{ $cuestionario->faltaDisciplinaria->descripcion_falta ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-6">
                            <span class="label">Nombre del Testigo</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->nombre_testigo ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <span class="label">Cargo del Testigo</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->cargo_testigo ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <span class="label">Evidencias Adicionales</span>
                        <div class="value">
                            {{ $cuestionario->faltaDisciplinaria->evidencias_adicionales ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="mb-2">
                        <span class="label">Comentarios Gestión Humana</span>
                        <div class="value">
                            {{ $cuestionario->faltaDisciplinaria->comentarios_gestion_humana ?? 'N/A' }}
                        </div>
                    </div>

                    <div class="mt-2">
                        <span class="label">Evidencia PDF</span><br>
                        @if($cuestionario->faltaDisciplinaria->pdf_evidencia)
                            <a href="{{ asset($cuestionario->faltaDisciplinaria->pdf_evidencia) }}"
                               target="_blank"
                               class="btn btn-outline-primary btn-sm mt-1">
                                Ver Evidencia PDF
                            </a>
                        @else
                            <span class="text-muted">No se ha cargado evidencia</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- RESPUESTAS DEL CUESTIONARIO --}}
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    Responder Preguntas
                </div>

                <div class="card-body">
                    <form action="{{ route('respuestas.store', $cuestionario->id) }}" method="POST">
                        @csrf

                        @foreach($cuestionario->preguntas as $pregunta)
                            <div class="mb-4 p-3 border rounded">
                                <label class="form-label fw-bold">
                                    {{ $loop->iteration }}. {{ $pregunta->pregunta }}
                                    @if($pregunta->requerida)
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>

                                @if($pregunta->tipo === 'texto')
                                    <textarea
                                        name="respuestas[{{ $pregunta->id }}]"
                                        class="form-control"
                                        rows="3"
                                        @if($pregunta->requerida) required @endif
                                    ></textarea>

                                @elseif($pregunta->tipo === 'seleccion')
                                    @foreach($pregunta->opciones as $opcion)
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="radio"
                                                   name="respuestas[{{ $pregunta->id }}]"
                                                   value="{{ trim($opcion) }}"
                                                   @if($pregunta->requerida) required @endif>
                                            <label class="form-check-label">
                                                {{ trim($opcion) }}
                                            </label>
                                        </div>
                                    @endforeach

                                @elseif($pregunta->tipo === 'multiple')
                                    @foreach($pregunta->opciones as $opcion)
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="respuestas[{{ $pregunta->id }}][]"
                                                   value="{{ trim($opcion) }}">
                                            <label class="form-check-label">
                                                {{ trim($opcion) }}
                                            </label>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('cuestionarios.show', $cuestionario->id) }}"
                               class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-success">
                                Guardar Respuestas
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <x-footer />

    {{-- ESTILOS CONSISTENTES --}}
    <style>
        .label {
            font-size: 0.85rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
        }

        .value {
            font-size: 0.95rem;
            font-weight: 500;
            color: #212529;
        }

        .card {
            border-radius: 8px;
            height: 100%;
        }

        .card-header {
            font-size: 0.95rem;
        }
    </style>

</x-app-layout>
