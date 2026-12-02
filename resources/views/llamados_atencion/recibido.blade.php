<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">
     <div class="contenedor-principal">
     <x-sidebar />
<div class="container">
    

    <h3 class="text-center mb-4">📄 Cargar Recibido del Llamado</h3>

    <table class="table table-bordered">
        
        <tr>
            <th>Trabajador</th>
            <td>{{ $llamado->trabajador }}</td>
        </tr>
        <tr>
            <th>Clase de Falta</th>
            <td>{{ $llamado->clase_falta }}</td>
        </tr>
        <tr>
            <th>Labor</th>
            <td>{{ $llamado->labor }}</td>
        </tr>
        <tr>
            <th>Fecha Notificación</th>
            <td>{{ $llamado->fecha_notificacion }}</td>
        </tr>
    </table>

    <form method="POST"
          action="{{ route('llamados_atencion.recibido.store', $llamado->id) }}"
          enctype="multipart/form-data">
        @csrf

        <div class="mb-3">
            <label class="form-label">📎 PDF Recibido</label>
            <input type="file" name="pdf_recibido" class="form-control" required>
            <small class="text-muted">Solo PDF – Máx 2MB</small>
        </div>

        <div class="text-center">
            <button class="btn btn-success">
                ✅ Confirmar Recibido
            </button>
            <a href="{{ route('llamados_atencion.index') }}"
               class="btn btn-secondary">
                ⬅ Volver
            </a>
        </div>
    </form>

</div>
     </div>
 <x-footer />
</x-app-layout>