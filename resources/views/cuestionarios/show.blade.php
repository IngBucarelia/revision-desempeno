<x-app-layout>
    <x-appbar />

    <div class="contenedor-principal">
         <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">
        <x-sidebar />

        <div class="container my-4" style="max-width: 900px;">

            {{-- TÍTULO --}}
            <div class="mb-4 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold">
                    Cuestionario: {{ $cuestionario->titulo }}
                </h4>

                <div class="d-flex gap-2">
                    <a href="{{ route('cuestionarios.responder', $cuestionario->id) }}"
                       class="btn btn-success btn-sm">
                        Responder
                    </a>
                    <a href="{{ route('cuestionarios.respuestas', $cuestionario->id) }}"
                       class="btn btn-info btn-sm">
                        Ver Respuestas
                    </a>
                </div>
            </div>

            {{-- INFORMACIÓN DE LA FALTA --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light fw-bold">
                    Información de la Falta
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <span class="label">Código</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->codigo }}
                            </div>
                        </div>

                        <div class="col-md-4">
                            <span class="label">Empleado</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->nombre_trabajador }}
                            </div>
                        </div>

                        <div class="col-md-4">
                            <span class="label">Documento</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->numero_documento_trabajador }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PREGUNTAS DEL CUESTIONARIO --}}
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    Preguntas del Cuestionario
                </div>

                <div class="card-body">

                    @if($cuestionario->preguntas->count() > 0)

                        <div class="list-group mb-4">
                            @foreach($cuestionario->preguntas as $pregunta)
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                {{ $loop->iteration }}. {{ $pregunta->pregunta }}
                                            </h6>

                                            <small class="text-muted">
                                                Tipo: {{ ucfirst($pregunta->tipo) }} |
                                                {{ $pregunta->requerida ? 'Requerida' : 'Opcional' }}
                                                @if($pregunta->opciones)
                                                    | Opciones: {{ implode(', ', $pregunta->opciones) }}
                                                @endif
                                            </small>
                                        </div>

                                        <div class="d-flex gap-1">
                                            <a href="{{ route('preguntas.edit', $pregunta->id) }}"
                                               class="btn btn-warning btn-sm">
                                                ✏️
                                            </a>

                                            <form action="{{ route('preguntas.destroy', $pregunta->id) }}"
                                                  method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="btn btn-danger btn-sm"
                                                        onclick="return confirm('¿Eliminar esta pregunta?')">
                                                    🗑️
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    @else
                        <div class="alert alert-info">
                            No hay preguntas en este cuestionario.
                            <a href="{{ route('preguntas.create', $cuestionario->id) }}"
                               class="alert-link">
                                Agregar preguntas
                            </a>
                        </div>
                    @endif

                    {{-- ACCIONES --}}
                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('preguntas.create', $cuestionario->id) }}"
                           class="btn btn-primary">
                            Agregar Preguntas
                        </a>

                        <a href="{{ route('faltas_disciplinarias.fase2', $cuestionario->falta_disciplinaria_id) }}"
                           class="btn btn-outline-secondary">
                            Volver a la Falta
                        </a>

                        <form action="{{ route('cuestionarios.destroy', $cuestionario->id) }}"
                              method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="btn btn-danger"
                                    onclick="return confirm('¿Eliminar este cuestionario?')">
                                Eliminar Cuestionario
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <x-footer />

    {{-- ESTILOS REUTILIZADOS --}}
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
        }

        .card-header {
            font-size: 0.95rem;
        }
    </style>

</x-app-layout>
