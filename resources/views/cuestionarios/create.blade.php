<x-app-layout>
    <x-appbar />
 <div class="contenedor-principal">
        <x-sidebar />
    <div class="container my-4" style="max-width: 900px;">
        <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

        {{-- TÍTULO --}}
       
        <div class="mb-4">
            <h4 class="fw-bold">Crear Cuestionario – Falta Disciplinaria</h4>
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
                        <div class="value">{{ $falta->codigo }}</div>
                    </div>
                    <div class="col-md-4">
                        <span class="label">Empleado</span>
                        <div class="value">{{ $falta->nombre_trabajador }}</div>
                    </div>
                    <div class="col-md-4">
                        <span class="label">Documento</span>
                        <div class="value">{{ $falta->numero_documento_trabajador }}</div>
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-6">
                        <span class="label">Tipo de Falta</span>
                        <div class="value">{{ $falta->tipo_falta }}</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <span class="label">Descripción de la Falta</span>
                        <div class="value text-muted">
                            {{ $falta->descripcion_falta }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- FORMULARIO --}}
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white fw-bold">
                Datos del Cuestionario
            </div>

            <div class="card-body">
                <form action="{{ route('cuestionarios.store', $falta->id) }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Título del Cuestionario
                        </label>
                        <input
                            type="text"
                            name="titulo"
                            class="form-control"
                            placeholder="Ej: Descargos por incumplimiento de normas"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            Descripción
                        </label>
                        <textarea
                            name="descripcion"
                            class="form-control"
                            rows="4"
                            placeholder="Descripción general del cuestionario..."
                        ></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">
                            Cancelar
                        </a>
                        <button type="submit" class="btn btn-success">
                            Guardar Cuestionario
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
    </div>
    <x-footer />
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
