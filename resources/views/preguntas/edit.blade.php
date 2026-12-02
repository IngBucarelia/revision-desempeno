<x-app-layout>
    <x-appbar />

    <div class="contenedor-principal">
        <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">
        <x-sidebar />

        <div class="container my-4" style="max-width: 900px;">

    <div class="container mt-4">
        <h2>Editar Pregunta</h2>

        <form action="{{ route('preguntas.update', $pregunta->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="pregunta-item mb-3 p-3 border rounded">

                <div class="row">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Pregunta</label>
                        <input type="text"
                               name="pregunta"
                               class="form-control"
                               value="{{ $pregunta->pregunta }}"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tipo</label>
                        <select name="tipo" class="form-control tipo-select" required>
                            <option value="texto" {{ $pregunta->tipo == 'texto' ? 'selected' : '' }}>Texto</option>
                            <option value="seleccion" {{ $pregunta->tipo == 'seleccion' ? 'selected' : '' }}>Selección única</option>
                            <option value="multiple" {{ $pregunta->tipo == 'multiple' ? 'selected' : '' }}>Selección múltiple</option>
                        </select>
                    </div>
                </div>

                <div class="row mt-2 opciones-container"
                     style="{{ $pregunta->tipo == 'texto' ? 'display:none;' : '' }}">
                    <div class="col-md-8">
                        <label class="form-label">Opciones</label>
                        <input type="text"
                               name="opciones"
                               class="form-control"
                               value="{{ $pregunta->opciones ? implode(',', $pregunta->opciones) : '' }}">
                        <small class="text-muted">
                            Ejemplo: Sí, No, Tal vez
                        </small>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox"
                                   name="requerida"
                                   class="form-check-input"
                                   value="1"
                                   {{ $pregunta->requerida ? 'checked' : '' }}>
                            <label class="form-check-label">
                                Pregunta requerida
                            </label>
                        </div>
                    </div>
                </div>

            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('cuestionarios.show', $pregunta->cuestionario_id) }}"
                   class="btn btn-secondary">
                    Cancelar
                </a>

                <button type="submit" class="btn btn-primary">
                    Actualizar
                </button>
            </div>

        </form>
    </div>
        </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tipoSelect = document.querySelector('.tipo-select');
            const opcionesContainer = document.querySelector('.opciones-container');

            function toggleOpciones() {
                if (tipoSelect.value === 'texto') {
                    opcionesContainer.style.display = 'none';
                } else {
                    opcionesContainer.style.display = 'block';
                }
            }

            tipoSelect.addEventListener('change', toggleOpciones);

            toggleOpciones();
        });
    </script>

</x-app-layout>