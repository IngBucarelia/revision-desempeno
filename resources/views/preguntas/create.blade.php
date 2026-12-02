<x-app-layout>
    <x-appbar />

    <div class="contenedor-principal">
        <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">
        <x-sidebar />

        <div class="container my-4" style="max-width: 900px;">

            {{-- TÍTULO --}}
            <div class="mb-4">
                <h4 class="fw-bold">
                    Agregar Preguntas – {{ $cuestionario->titulo }}
                </h4>
                <hr>
            </div>

            {{-- INFORMACIÓN DE LA FALTA --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light fw-bold">
                    Información de la Falta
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
                            <span class="label">Trabajador</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->nombre_trabajador ?? 'N/A' }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <span class="label">Fecha</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->fecha_falta ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-6">
                            <span class="label">Nombre Testigo</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->nombre_testigo ?? 'N/A' }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <span class="label">Cargo Testigo</span>
                            <div class="value">
                                {{ $cuestionario->faltaDisciplinaria->cargo_testigo ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-12">
                            <span class="label">Descripción de la Falta</span>
                            <div class="value text-muted">
                                {{ $cuestionario->faltaDisciplinaria->descripcion_falta ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-12">
                            <span class="label">Comentarios Gestión Humana</span>
                            <div class="value text-muted">
                                {{ $cuestionario->faltaDisciplinaria->comentarios_gestion_humana ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <span class="label">Evidencia PDF</span>
                            <div class="value">
                                @if($cuestionario->faltaDisciplinaria->pdf_evidencia)
                                    <a href="{{ asset($cuestionario->faltaDisciplinaria->pdf_evidencia) }}"
                                       target="_blank"
                                       class="btn btn-outline-primary btn-sm">
                                        Ver Evidencia
                                    </a>
                                @else
                                    <span class="text-muted">No se ha cargado evidencia</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- FORMULARIO DE PREGUNTAS --}}
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    Preguntas del Cuestionario
                </div>

                <div class="card-body">
                    <form id="preguntasForm"
                          action="{{ route('preguntas.store', $cuestionario->id) }}"
                          method="POST">
                        @csrf

                        <div id="preguntasContainer">
                            <div class="pregunta-item mb-3 p-3 border rounded">
                                <div class="row">
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold">Pregunta</label>
                                        <input type="text"
                                               name="preguntas[0][texto]"
                                               class="form-control"
                                               required>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Tipo</label>
                                        <select name="preguntas[0][tipo]"
                                                class="form-control tipo-select"
                                                required>
                                            <option value="texto">Texto</option>
                                            <option value="seleccion">Selección única</option>
                                            <option value="multiple">Selección múltiple</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mt-2 opciones-container" style="display:none;">
                                    <div class="col-md-8">
                                        <label class="form-label">Opciones</label>
                                        <input type="text"
                                               name="preguntas[0][opciones]"
                                               class="form-control">
                                        <small class="text-muted">
                                            Ejemplo: Sí, No, Tal vez
                                        </small>
                                    </div>
                                </div>

                                <div class="row mt-2">
                                    <div class="col-md-12">
                                        <div class="form-check">
                                            <input type="checkbox"
                                                   name="preguntas[0][requerida]"
                                                   class="form-check-input"
                                                   value="1">
                                            <label class="form-check-label">
                                                Pregunta requerida
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <button type="button"
                                        class="btn btn-danger btn-sm mt-2 remove-pregunta">
                                    Eliminar
                                </button>
                            </div>
                        </div>

                        <button type="button"
                                id="addPregunta"
                                class="btn btn-success btn-sm mb-3">
                            + Agregar otra pregunta
                        </button>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('cuestionarios.show', $cuestionario->id) }}"
                               class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                Guardar Preguntas
                            </button>
                        </div>
                    </form>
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
            height: 100%;
        }

        .card-header {
            font-size: 0.95rem;
            
        }
    </style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let preguntaCount = 1;
    const container = document.getElementById('preguntasContainer');
    const addButton = document.getElementById('addPregunta');

    // Agregar nueva pregunta
    addButton.addEventListener('click', function() {
        const newPregunta = container.firstElementChild.cloneNode(true);
        const newIndex = preguntaCount++;
        
        // Actualizar names y IDs
        newPregunta.querySelectorAll('[name]').forEach(el => {
            const name = el.getAttribute('name').replace('[0]', `[${newIndex}]`);
            el.setAttribute('name', name);
        });

        // Limpiar valores
        newPregunta.querySelector('input[type="text"]').value = '';
        newPregunta.querySelector('.opciones-container input').value = '';
        newPregunta.querySelector('.form-check-input').checked = false;
        newPregunta.querySelector('.opciones-container').style.display = 'none';

        container.appendChild(newPregunta);
        initEventListeners();
    });

    // Manejar cambio de tipo de pregunta
    function initEventListeners() {
        document.querySelectorAll('.tipo-select').forEach(select => {
            select.addEventListener('change', function() {
                const opcionesContainer = this.closest('.pregunta-item').querySelector('.opciones-container');
                opcionesContainer.style.display = this.value === 'texto' ? 'none' : 'block';
            });
        });

        // Eliminar pregunta
        document.querySelectorAll('.remove-pregunta').forEach(btn => {
            btn.addEventListener('click', function() {
                if (container.children.length > 1) {
                    this.closest('.pregunta-item').remove();
                }
            });
        });
    }

    initEventListeners();
});
</script>
</x-app-layout>
