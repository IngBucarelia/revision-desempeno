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
                    Respuestas del Cuestionario – {{ $cuestionario->titulo }}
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
                </div>
            </div>

            {{-- RESPUESTAS --}}
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    Respuestas del Cuestionario
                </div>

                <div class="card-body">
                    @if($cuestionario->preguntas->count() > 0)
                        @foreach($cuestionario->preguntas as $pregunta)
                            <div class="mb-4 p-3 border rounded">
                                <h6 class="fw-bold mb-1">
                                    {{ $loop->iteration }}. {{ $pregunta->pregunta }}
                                </h6>

                                <div class="mb-2">
                                    <span class="label">Respuesta</span>
                                    <div class="value">
                                        @php
                                            $respuesta = $pregunta->respuestaPorFalta($cuestionario->falta_disciplinaria_id);
                                        @endphp

                                        @if($respuesta)
                                            @if(is_array(json_decode($respuesta->respuesta)))
                                                {{ implode(', ', json_decode($respuesta->respuesta)) }}
                                            @else
                                                {{ $respuesta->respuesta }}
                                            @endif
                                        @else
                                            <span class="text-muted">Sin responder</span>
                                        @endif
                                    </div>
                                </div>

                                <small class="text-muted">
                                    Tipo: {{ ucfirst($pregunta->tipo) }} |
                                    {{ $pregunta->requerida ? 'Requerida' : 'Opcional' }}
                                </small>
                            </div>
                        @endforeach
                    @else
                        <div class="alert alert-info">
                            No hay preguntas en este cuestionario.
                        </div>
                    @endif

                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <a href="{{ route('cuestionarios.show', $cuestionario->id) }}"
                           class="btn btn-outline-secondary">
                            Volver
                        </a>

                        <a href="{{ route('cuestionarios.responder', $cuestionario->id) }}"
                           class="btn btn-primary">
                            Editar Respuestas
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <x-footer />

    {{-- ESTILOS UNIFICADOS --}}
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
