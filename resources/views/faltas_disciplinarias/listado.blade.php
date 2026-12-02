<x-app-layout>
    <x-appbar />




<link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal">
        <x-sidebar />

        <div class="container mt-4 d-flex flex-column align-items-center" style="margin-bottom: 300px">
    <div class="contenido">
        <div class="container">

            @if($procesos->isEmpty())
                <div class="alert alert-warning">
                    No se encontraron procesos para este número de documento.
                </div>
            @else
                <h2 class="titulo_formulario">
                    Faltas Disciplinarias para el documento:
                    <span style="color:#333">
                        {{ $procesos->first()->numero_documento_trabajador }}
                    </span>
                </h2>

                <table class="table table-striped mt-3">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th colspan="4">Creación</th>
                            <th>Proceso</th>
                            <th>Falta</th>
                            <th>Cantidad</th>
                            <th>Trabajo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($procesos as $proceso)
                            <tr>
                                <td>{{ $proceso->nombre_trabajador }}</td>
                                <td colspan="4">{{ $proceso->fecha_reporte }}</td>
                                <td>{{ $proceso->fecha_falta }}</td>
                                <td>{{ $proceso->clase_falta }}</td>
                                <td>{{ $proceso->cantidad }}</td>
                                <td>{{ $proceso->labor }}</td>
                                <td>
                                    <a href="{{ route('faltas_disciplinarias.detalle', $proceso->id) }}"
                                       class="btn btn-info btn-sm">
                                        👁️ Ver Detalle
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

        </div>
    </div>
</div>

        <style>
            
/* Contenedor principal */
.container {
    width: 80%;
    max-width: 800px;
    background: white;
    padding: 20px;
    margin: 20px auto;
    border-radius: 10px;
    box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
}

/* Título principal */
.titulo-principal {
    text-align: center;
    color: #333;
    font-size: 24px;
    margin-bottom: 20px;
}

/* Secciones */
.seccion {
    border: 2px solid #ddd;
    background: #fafafa;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 8px;
}

/* Títulos de las secciones */
.titulo-seccion {
    background: #218838;
    color: white;
    padding: 10px;
    margin: -15px -15px 15px -15px;
    border-radius: 8px 8px 0 0;
    font-size: 18px;
}

/* Campos de entrada */
input, select {
    width: 100%;
    padding: 8px;
    margin-top: 5px;
    margin-bottom: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

/* Botón */
.boton-guardar {
    text-align: center;
}

button {
    background: #28a745;
    color: white;
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
}

button:hover {
    background: #218838;
}
        </style>
</div>

<x-footer />

</x-app-layout>

