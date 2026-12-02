<x-app-layout>
    <x-appbar />
 <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <div class="contenedor-principal" style="
    display:flex;
    min-height:100vh;
    background:
    linear-gradient(
        135deg,
        #dfe8cf 0%,
        #eef3e7 40%,
        #dbe7d3 100%
    );
">
        
        {{-- Sidebar --}}
        <x-sidebar />

        {{-- CONTENIDO --}}
        <div class="contenido-principal flex-grow-1">

            <div class="container-fluid py-4 px-4">

                {{-- HEADER --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                    <div>
                        <h1 class="fw-bold mb-1 titulo-principal">
                            Registrar Estado de Gestación
                        </h1>

                        <p class="text-muted mb-0">
                            Gestión y registro de beneficiarias y familiares del trabajador.
                        </p>
                    </div>

                    <a href="{{ route('gestacion.index') }}" class="btn btn-outline-secondary px-4 py-2 rounded-3 shadow-sm">
                        ← Volver al listado
                    </a>

                </div>

                {{-- CARD PRINCIPAL --}}
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden card-formulario">

                    {{-- HEADER CARD --}}
                    <div class="card-header border-0 py-4 px-4 header-formulario">

                        <div class="d-flex align-items-center gap-3">
                            <div class="icono-header">
                                👶
                            </div>

                            <div>
                                <h4 class="mb-1 fw-bold text-white">
                                    Nuevo Registro
                                </h4>

                                <small class="text-white-50">
                                    Complete toda la información requerida correctamente.
                                </small>
                            </div>
                        </div>

                    </div>

                    {{-- BODY --}}
                    <div class="card-body p-4 p-lg-5 bg-white">

                        <form action="{{ route('gestacion.store') }}" method="POST">
                            @csrf

                            {{-- SECCIÓN DATOS TRABAJADOR --}}
                            <div class="bloque-formulario mb-5">

                                <div class="titulo-seccion mb-4">
                                    <span class="badge rounded-pill bg-success px-3 py-2">
                                        Información del Trabajador
                                    </span>
                                </div>

                                <div class="row g-4">

                                    {{-- CÉDULA --}}
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold text-dark">
                                            Cédula del Trabajador
                                        </label>

                                        <input
                                            type="text"
                                            name="cedula"
                                            class="form-control input-custom"
                                            placeholder="Ingrese la cédula"
                                            required
                                        >
                                    </div>

                                    {{-- NOMBRE --}}
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold text-dark">
                                            Nombre del Trabajador
                                        </label>

                                        <input
                                            type="text"
                                            name="nombre_trabajador"
                                            class="form-control input-custom"
                                            placeholder="Ingrese el nombre completo"
                                            required
                                        >
                                    </div>

                                </div>

                            </div>

                            {{-- SECCIÓN GESTANTE --}}
                            <div class="bloque-formulario mb-5">

                                <div class="titulo-seccion mb-4">
                                    <span class="badge rounded-pill bg-primary px-3 py-2">
                                        Información de la Gestante
                                    </span>
                                </div>

                                <div class="row g-4">

                                    {{-- NOMBRE ESPOSA --}}
                                    <div class="col-md-12">

                                        <label class="form-label fw-semibold text-dark">
                                            Nombre de la Esposa / Gestante
                                        </label>

                                        <input
                                            type="text"
                                            name="nombre_esposa"
                                            class="form-control input-custom input-destacado"
                                            placeholder="Ingrese nombre completo"
                                            required
                                        >

                                    </div>

                                    {{-- FECHA DOCUMENTO --}}
                                    <div class="col-md-4">

                                        <label class="form-label fw-semibold text-dark">
                                            Fecha Documento
                                        </label>

                                        <input
                                            type="date"
                                            name="fecha_documento"
                                            class="form-control input-custom"
                                        >

                                    </div>

                                    {{-- ESTADO --}}
                                    <div class="col-md-4">

                                        <label class="form-label fw-semibold text-dark">
                                            Caso / Estado
                                        </label>

                                        <select
                                            name="caso"
                                            class="form-select input-custom"
                                        >
                                            <option value="GESTACIÓN">
                                                EN GESTACIÓN
                                            </option>

                                            <option value="NACIO">
                                                NACIÓ
                                            </option>

                                            <option value="OTRO">
                                                OTRO
                                            </option>
                                        </select>

                                    </div>

                                    {{-- FECHA NACIMIENTO --}}
                                    <div class="col-md-4">

                                        <label class="form-label fw-semibold text-dark">
                                            Fecha Nacimiento
                                        </label>

                                        <input
                                            type="date"
                                            name="fecha_nacimiento"
                                            class="form-control input-custom"
                                        >

                                    </div>

                                </div>

                            </div>

                            {{-- BOTONES --}}
                            <div class="d-flex justify-content-end gap-3 pt-3 border-top">

                                <a href="{{ route('gestacion.index') }}"
                                   class="btn btn-light border px-4 py-2 rounded-3 fw-semibold">

                                    Cancelar

                                </a>

                                <button
                                    type="submit"
                                    class="btn btn-success px-5 py-2 rounded-3 fw-semibold shadow-sm btn-guardar"
                                >
                                    Guardar Registro
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>
<script>
            document.querySelector('input[name="cedula"]').addEventListener('change', function () {
            const documento = this.value;

            // ================= EMPLEADO =================
            fetch(`/buscar-empleado/${documento}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'found') {
                        document.querySelector('input[name="cedula"]').value = data.empleado.codigo;
                        document.querySelector('input[name="nombre_trabajador"]').value = data.empleado.nombre;
                        document.querySelector('input[name="cargo"]').value = data.empleado.labor ?? '';
                        document.querySelector('input[name="fecha_ingreso"]').value = data.empleado.fecha_ingreso;
                        document.querySelector('input[name="fecha_terminacion"]').value = data.empleado.fecha_terminacion;
                    } else {
                        alert('El usuario no existe. Por favor crear empleado.');
                        window.location.href = '/empleados/create';
                    }
                });

            // ================= PRORROGAS =================
            fetch(`/buscar-prorrogas/${documento}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'found') {

                        document.querySelector('input[name="prorrogas"]').value = data.total;

                        // 👇 ESTA ES LA QUE TE INTERESA
                        document.querySelector('input[name="fecha_vencimiento"]').value = data.ultima_fecha;

                        const btn = document.getElementById('verProrrogasBtn');
                        btn.href = data.detalle_url;
                        btn.style.display = 'inline-block';

                    } else {

                        document.querySelector('input[name="prorrogas"]').value = 0;
                        document.querySelector('input[name="fecha_vencimiento"]').value = '';

                        document.getElementById('verProrrogasBtn').style.display = 'none';
                    }
                });
        });
            </script>
<style>

.contenedor-principal{
    display: flex;
    min-height: 100vh;
   
}

.contenido-principal{
    flex: 1;
    margin-left: 20px;
    padding-right: 20px;
    background: transparent !important;
}

.titulo-principal{
    font-size: 3rem;
    color: #2f7d32;
    font-weight: 800;
}

.card-formulario{
    background: rgba(255,255,255,0.97);
    backdrop-filter: blur(10px);
}

.header-formulario{
    background: linear-gradient(135deg, #2f7d32, #6cbf67);
}

.icono-header{
    width: 60px;
    height: 60px;
    border-radius: 18px;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.bloque-formulario{
    background: #f8faf8;
    border-radius: 24px;
    padding: 30px;
    border: 1px solid #edf1ed;
}

.input-custom{
    border-radius: 14px;
    border: 1px solid #d8dfd8;
    padding: 14px 16px;
    font-size: 15px;
    transition: all .25s ease;
    box-shadow: none !important;
}

.input-custom:focus{
    border-color: #5e8050;
    box-shadow: 0 0 0 4px rgba(94,128,80,.15) !important;
}

.input-destacado{
    border: 2px solid #0d6efd30;
    background: #f8fbff;
}

.btn-guardar{
    background: linear-gradient(135deg, #5e8050, #6cbf67);
    border: none;
    transition: .25s ease;
}

.btn-guardar:hover{
    transform: translateY(-2px);
    opacity: .95;
}

@media(max-width: 992px){

    .contenedor-principal{
        flex-direction: column;
    }

    .contenido-principal{
        margin-left: 0;
        padding: 15px;
    }

    .titulo-principal{
        font-size: 2rem;
    }

}

</style>

<style>

body{
    background: #f4f6f9 !important;
}

main{
    background: transparent !important;
}

.min-h-screen{
    background: transparent !important;
}

.bg-gray-100{
    background: #f4f6f9 !important;
}

.contenedor-principal{
    background: transparent !important;
}

</style>