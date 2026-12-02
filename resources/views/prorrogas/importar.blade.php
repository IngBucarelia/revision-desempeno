<x-app-layout>
    <x-appbar />
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal">
        <x-sidebar />

        <div class="container mt-4">
            <h2 class="titulo_formulario">Cargue Masivo de Prórrogas</h2>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="{{ route('prorrogas.importar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Archivo Excel / CSV</label>
                    <input type="file" name="archivo" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-success">
                    📥 Importar Prórrogas
                </button>
            </form>

            <br>

        </div>

        @if(session('resumen'))
            <div class="alert alert-info">
                <strong>Resumen del cargue:</strong><br>
                ✔ Creados: {{ session('resumen.creados') }} <br>
                🔁 Actualizados: {{ session('resumen.actualizados') }} <br>
                ⚠ Omitidos: {{ session('resumen.omitidos') }}
            </div>
        @endif

        @if(session('archivoErrores'))
            <div class="alert alert-warning">
                Se encontraron errores en algunas filas.<br>
                <a href="{{ asset('storage/' . session('archivoErrores')) }}" target="_blank">
                    📄 Descargar archivo de errores
                </a>
            </div>
        @endif

    </div>

    <x-footer />
</x-app-layout>
