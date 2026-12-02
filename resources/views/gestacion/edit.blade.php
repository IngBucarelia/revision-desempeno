<x-app-layout>
    <x-appbar />
    <div class="contenedor-principal">
        <x-sidebar />
        <div class="container mt-4">
            <div class="card shadow-sm border-0">
                <div class="card-header text-white d-flex justify-content-between align-items-center" style="background-color: #f39c12;">
                    <h4 class="mb-0">Actualizar Registro de Gestación</h4>
                    <span class="badge bg-white text-dark">ID: {{ $registro->id }}</span>
                </div>
                <div class="card-body">
                    <form action="{{ route('gestacion.update', $registro->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-12">
                                <h5 class="text-muted border-bottom pb-2 mb-3">Datos del Trabajador</h5>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="fw-bold">Cédula</label>
                                <input type="text" name="cedula" class="form-control bg-light" value="{{ $registro->cedula }}" readonly>
                                <small class="text-muted">La cédula no es editable para mantener la integridad.</small>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="fw-bold">Nombre del Trabajador</label>
                                <input type="text" name="nombre_trabajador" class="form-control" value="{{ $registro->nombre_trabajador }}" required>
                            </div>

                            <div class="col-12 mt-3">
                                <h5 class="text-primary border-bottom pb-2 mb-3">Información de la Esposa / Gestante</h5>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="fw-bold">Nombre Completo de la Esposa</label>
                                <input type="text" name="nombre_esposa" class="form-control" value="{{ $registro->nombre_esposa }}" required style="border-left: 5px solid #0d6efd;">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="fw-bold">Fecha del Documento</label>
                                <input type="date" name="fecha_documento" class="form-control" value="{{ $registro->fecha_documento }}">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="fw-bold">Estado Actual (Caso)</label>
                                <select name="caso" class="form-select border-primary">
                                    <option value="EN PROCESO" {{ $registro->caso == 'EN PROCESO' ? 'selected' : '' }}>EN PROCESO (GESTACIÓN)</option>
                                    <option value="NACIO" {{ $registro->caso == 'NACIO' ? 'selected' : '' }}>NACIO</option>
                                    <option value="FALLECIMIENTO DEL BEBE" {{ $registro->caso == 'FALLECIMIENTO DEL BEBE' ? 'selected' : '' }}>FALLECIMIENTO DEL BEBE</option>
                                    <option value="OTRO" {{ $registro->caso == 'OTRO' ? 'selected' : '' }}>OTRO</option>
                                </select>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="fw-bold">Fecha de Nacimiento</label>
                                <input type="date" name="fecha_nacimiento" class="form-control" value="{{ $registro->fecha_nacimiento }}">
                                <small class="text-muted">Registrar solo cuando el caso sea 'NACIO'.</small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="fw-bold">Disponibilidad del Registro</label>
                                <select name="activo" class="form-select">
                                    <option value="1" {{ $registro->activo ? 'selected' : '' }}>Activo (Visible en alertas)</option>
                                    <option value="0" {{ !$registro->activo ? 'selected' : '' }}>Inhabilitado / Archivado</option>
                                </select>
                            </div>
                        </div>

                        <div class="hr-line-dashed mt-4"></div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('gestacion.index') }}" class="btn btn-secondary">
                                Volver al Listado
                            </a>
                            <button type="submit" class="btn btn-warning px-5 fw-bold">
                                Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <style>
        .card-header { border-radius: 8px 8px 0 0 !important; }
        .form-control:focus, .form-select:focus {
            box-shadow: 0 0 0 0.25 margin-bottom: 30px; border-color: #f39c12;
        }
    </style>
</x-app-layout>