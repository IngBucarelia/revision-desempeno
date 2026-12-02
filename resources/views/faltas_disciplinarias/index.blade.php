<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal">
        <x-sidebar />

    <main style="flex:1;">
        <div class="container mt-4 d-flex flex-column align-items-center" style="margin-bottom: 300px; margin-left: -20px;">
            <div class="contenido">
                <h2 class="titulo_formulario">Faltas Disciplinarias por Gestionar </h2><br>  
                 <a href="{{ route('faltas.reporte') }}" class="btn btn-danger">
            📄 Generar reporte PDF
            </a><br><br>
                <!-- Buscador en tiempo real -->
                <input type="text" id="searchInput" class="form-control mb-3" placeholder="Buscar proceso disciplinario...">

                <table class="table table-hover table-striped text-center mx-auto">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Documento</th>
                            <th>Nombre</th>
                            <th>Labor</th>
                            <th>Fecha Reporte</th>
                            <th>Fecha Falta</th>
                            <th>Tipo Falta</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaFaltas">
                        @foreach($faltas as $falta)
                            <tr>
                                <td>{{ $falta->codigo }}</td>
                                <td>{{ $falta->numero_documento_trabajador }}</td>
                                <td>{{ $falta->nombre_trabajador }}</td>
                                <td>{{ $falta->labor }}</td>
                                <td>{{ $falta->fecha_reporte }}</td>
                                <td>{{ $falta->fecha_falta }}</td>
                                <td>{{ $falta->clase_falta }}</td>
                                <td>
                                     @if(auth()->user()->role_id == 1  || auth()->user()->role_id == 2)
                                    <a href="{{ route('faltas_disciplinarias.fase0', $falta->id) }}" class="btn btn-warning btn-sm mb-1">👁️ Gestionar</a>
                                     @endif
                                     @if(auth()->user()->role_id == 1  )
                                    <form action="{{ route('faltas_disciplinarias.destroy', $falta) }}" method="POST" class="d-inline" onsubmit="return confirmarEliminacion()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">🗑️ Eliminar</button>
                                    </form>
                                    @endif
                                </td>
                            </tr> 
                        @endforeach
                    </tbody>
                </table>

                <!-- Links de paginación -->
                <div id="paginationLinks">
                    {{ $faltas->links() }}
                </div>

                <br>
                <a href="{{ route('faltas_disciplinarias.create') }}" class="btn btn-success"> 📝 Crear Nueva Falta Disciplinaria</a><br>
                <a href="{{ route('faltas_disciplinarias.buscar') }}" class="btn btn-info"> 🔍 Buscar Falta Disicplinaria</a><br>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary"> 🏠 Ir a Inicio</a>
            </div>
        </div>
    </main>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            function fetch_data(page, query = '') {
                fetch(`?page=${page}&search=${query}`)
                    .then(response => response.text())
                    .then(data => {
                        let parser = new DOMParser();
                        let doc = parser.parseFromString(data, 'text/html');
                        let newRows = doc.querySelector("#tablaFaltas").innerHTML;
                        let newPagination = doc.querySelector("#paginationLinks").innerHTML;
                        document.getElementById("tablaFaltas").innerHTML = newRows;
                        document.getElementById("paginationLinks").innerHTML = newPagination;
                    });
            }

            // Manejar cambio de página
            document.addEventListener("click", function (e) {
                if (e.target.closest(".pagination a")) {
                    e.preventDefault();
                    let page = e.target.getAttribute("href").split("page=")[1];
                    let query = document.getElementById("searchInput").value;
                    fetch_data(page, query);
                }
            });

            // Buscador predictivo
            document.getElementById("searchInput").addEventListener("keyup", function () {
                let query = this.value;
                fetch_data(1, query);
            });
        });

        function confirmarEliminacion() {
            return confirm("¿Estás seguro de que deseas eliminar esta falta disciplinaria?");
        }
    </script>

    <x-footer />
    <style>
        header, .appbar, x-appbar {
    position: fixed;
    top: 0;
    width: 100%;
    height: 60px; /* Ajusta a la altura real de tu appbar */
    z-index: 1100; /* Mayor que el de la sidebar */
}

/* 2. Ajusta la Sidebar para que empiece DEBAJO del appbar */
.sidebar {
    width: 250px;
    height: calc(100vh - 60px); /* Resta la altura del appbar */
    position: fixed;
    top: 60px; /* Empieza donde termina el appbar */
    left: 0;
    overflow-y: auto;
    z-index: 1000;
}

.contenedor-principal {
        display: flex;
        /* El alto mínimo es la pantalla menos el AppBar y el Footer */
        /* Ajusta 60px (AppBar) y 100px (Footer) según tus medidas reales */
        min-height: calc(100vh - 60px - 100px); 
        position: relative;
    }

    /* 2. Sidebar con posición Sticky */
    .sidebar {
        width: 250px;
        background-color: #135b13;
        /* Sticky hace que se quede fija mientras haces scroll, 
           pero respeta los límites de su contenedor padre */
        position: sticky;
        top: 60px; /* Se detiene 60px abajo para no tapar el AppBar */
        height: calc(100vh - 60px); /* Su altura máxima es lo que queda de pantalla */
        overflow-y: auto; /* Si el menú es largo, permite scroll interno */
        z-index: 10;
    }

    /* 3. El contenido principal */
    .contenido-dinamico {
        flex: 1; /* Ocupa el resto del ancho disponible */
        padding: 20px;
        background-color: #f4f4f4;
    }

    /* 4. Ajustes para el AppBar y Footer (si no los tienen) */
    .appbar {
        height: 60px;
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
    }

    footer {
        height: 100px; /* Ajusta esto a la altura de tu footer */
        position: relative;
        z-index: 1000;
        width: 100%;
    }
    </style>
</x-app-layout>
