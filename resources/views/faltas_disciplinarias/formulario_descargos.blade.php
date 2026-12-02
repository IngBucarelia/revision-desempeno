<x-app-layout>
    <x-appbar />

<link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
<link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">
 <div class="contenedor-principal">
     <x-sidebar />
     <div class="container mt-4 d-flex flex-column align-items-center" style="margin-bottom: 300px"> 
        <div class="card-header">
            @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
            <h2>Acta de Descargos</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('faltas_disciplinarias.guardar_descargos', $proceso->id) }}" method="POST">
                @csrf
                
                <!-- Encabezado estático -->
                <div class="mb-4">
                    <p>En Puerto Wilches, a los {{ now()->locale('es')->translatedFormat('d') }} días del mes de {{ now()->locale('es')->translatedFormat('F') }} de {{ now()->locale('es')->translatedFormat('Y') }} siendo las {{ now()->format('h:i A') }} en la Sala de Gestión Humana donde funcionan las dependencias de la empresa PALMAS OLEAGINOSAS BUCARELIA S.A.S., se reúnen: por el Sindicato acompaña la diligencia el señor <strong id="firma_responsable_preview">[FIRMA RESPONSABLE]</strong> por la empresa la señora NANCY ELENA ROMERO NARVAEZ, Directora de Gestión Humana</p>
                </div>
                
                <!-- Sección dinámica 1 -->
                <div class="mb-4">
                    <p>El objeto fundamental de la presente diligencia, es el de escuchar en descargos al señor <strong>{{ $proceso->nombre_trabajador }}</strong> identificado con cédula de ciudadanía número <strong>{{ $proceso->numero_documento_trabajador }}</strong>, respecto a los hechos relacionados con el presunto incumplimiento de obligaciones especiales del trabajador y violación de prohibiciones.</p>
                </div>
                
                <!-- Secciones estáticas -->
                <div class="mb-4">
                    <p>Hechos que constituyen un presunto incumplimiento a los deberes y obligaciones que tiene como trabajador, los cuales se encuentran estipulados en el reglamento de PALMAS OLEAGINOSAS BUCARELIA S.A.S., el perfil del cargo, su contrato laboral. Hechos que se describieron en la citación a la Diligencia de Descargos, de la cual fue notificado al colaborador el día {{ \Carbon\Carbon::parse($proceso->fecha_envio_aviso)->locale('es')->translatedFormat('d \d\e\l \m\e\s \d\e F \d\e Y') }}, cumpliendo así con el tiempo que, según el procedimiento debe transcurrir entre la notificación y la Audiencia.</p>
                    
                    <p>Se le ofreció al trabajador citado la opción de estar acompañado en esta diligencia por un compañero de trabajo, para que actúe como testigo de la misma condición, expresa que viene acompañado de los representantes de la organización sindical.</p>
                </div>
                
                <!-- Sección dinámica 2 -->
                <div class="mb-4">
                    <p>El trabajador citado a descargos refiere sus generales de ley así, Nombre: <strong>{{ $proceso->nombre_trabajador }}</strong>, mayor de edad, identificado con la cédula de ciudadanía número <strong>{{ $proceso->numero_documento_trabajador }}</strong> residente 
                    <input type="text" name="direccion" class="form-control" placeholder="Dirección del trabajador" required>
                    , celular 
                    <input type="text" name="telefono" class="form-control" placeholder="Número de celular" required>
                    , funciones que desempeña actualmente son las relacionadas al cargo.</p>
                    <input type="text" name="labor" class="form-control" placeholder="labor desempeñada" required>
                </div>

                 
                
                <!-- Más secciones estáticas -->
                <div class="mb-4">
                    <p>Como secretaria actúa Nancy Elena Romero Narvaez, quien enterada manifiesta su aceptación.</p>
                    <p>Se exhorta al citado, para que dé respuesta en forma concreta y clara a cada uno de los interrogantes que se le efectuarán en el curso de la Diligencia de Descargos y se le solicita hablar en forma pausada para que sus respuestas y comentarios sean consignados en el Acta de la Diligencia fielmente.</p>
                </div>
                                
                            <!-- Preguntas dinámicas desde el cuestionario -->
                @foreach($proceso->cuestionarios as $cuestionario)
                    <h4>{{ $cuestionario->titulo }}</h4>

                    @foreach($cuestionario->preguntas as $pregunta)
                        <div class="mb-3">
                            <label class="form-label">{{ $pregunta->pregunta }}</label>

                            <textarea 
                                readonly
                                name="respuestas[{{ $pregunta->id }}]" 
                                class="form-control" 
                                rows="2"
                                @if($pregunta->requerida) required @endif>{{ $pregunta->respuestaPorFalta($proceso->id)?->respuesta }}</textarea>
                        </div>
                    @endforeach
                @endforeach

                <div class="mb-4">
                    <label for="comentarios" class="form-label">Comentarios adicionales:</label>
                    <textarea name="comentarios" id="comentarios" class="form-control" rows="4" required>{{ old('comentarios') }}</textarea>
                </div>


                
                <!-- Firmas -->
                <!-- Firmas -->
<div class="row mb-4">

    <div class="col-md-6">
        <label class="form-label">Persona implicada:</label>
        <input type="text"
            value="{{ $proceso->nombre_trabajador }}"
            name="firma_implicado"
            class="form-control"
            readonly>
    </div>

</div>

<div class="row mt-4">
    <div class="col-md-12">

        <div class="card shadow-sm">

            <div class="card-header bg-light fw-semibold">
                Información de Testigos
            </div>

            <div class="card-body">

                <div id="testigosContainer" class="row g-3">

                    <!-- TESTIGO -->
                    <div class="col-md-6 testigo-item">
                        <div class="border p-3 rounded h-100">

                            <div class="mb-2">
                                <label>Nombre completo</label>
                                <input type="text" name="testigos[0][nombre]" class="form-control">
                            </div>

                            <div class="mb-2">
                                <label>Cargo</label>
                                <input type="text" name="testigos[0][cargo]" class="form-control">
                            </div>

                            <button type="button" class="btn btn-danger btn-sm remove-testigo">
                                Eliminar
                            </button>

                        </div>
                    </div>

                </div>

                <button type="button" id="addTestigo" class="btn btn-success btn-sm mt-3">
                    + Agregar Testigo
                </button>

            </div>
        </div>
    </div>
</div>

<script>
let index = 1;

document.getElementById('addTestigo').addEventListener('click', function () {

    let container = document.getElementById('testigosContainer');

    let html = `
        <div class="col-md-6 testigo-item">
            <div class="border p-3 rounded h-100">

                <div class="mb-2">
                    <label>Nombre completo</label>
                    <input type="text" name="testigos[${index}][nombre]" class="form-control">
                </div>

                <div class="mb-2">
                    <label>Cargo</label>
                    <input type="text" name="testigos[${index}][cargo]" class="form-control">
                </div>

                <button type="button" class="btn btn-danger btn-sm remove-testigo">
                    Eliminar
                </button>

            </div>
        </div>
    `;

    container.insertAdjacentHTML('beforeend', html);
    index++;
});

document.addEventListener('click', function(e){
    if(e.target.classList.contains('remove-testigo')){
        e.target.closest('.testigo-item').remove();
    }
});
</script>

<script>
function actualizarFirmaPreview() {
    const primerTestigo = document.querySelector('input[name^="testigos"][name$="[nombre]"]');

    const preview = document.getElementById('firma_responsable_preview');

    if (primerTestigo && primerTestigo.value.trim() !== '') {
        preview.textContent = primerTestigo.value.toUpperCase();
    } else {
        preview.textContent = '[FIRMA RESPONSABLE]';
    }
}

// 🔥 Detectar cambios en TODOS los inputs de testigos
document.addEventListener('input', function(e) {
    if (e.target.name && e.target.name.includes('testigos') && e.target.name.includes('[nombre]')) {
        actualizarFirmaPreview();
    }
});

// 🔥 Ejecutar al cargar (por si ya hay datos)
document.addEventListener('DOMContentLoaded', actualizarFirmaPreview);
</script><br><br><br>
                
                <div class="mt-4 d-flex gap-2">

                    <button type="submit" class="btn btn-primary">
                    Guardar Acta de Descargos
                    </button>

                    <a href="{{ route('faltas_disciplinarias.descargos', $proceso->id) }}"
                    class="btn btn-danger">
                    <i class="fas fa-file-pdf"></i> Continuar
                    </a>

                    </div>

                    </form> 
        </div>
    </div>
</div>
<div class="modal fade" id="descargosPdfModal" tabindex="-1" aria-labelledby="descargosPdfModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="descargosPdfModalLabel">Descargos Registrados</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Descargos registrados correctamente. ¿Deseas imprimir el acta en PDF?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No, gracias</button>
                <a href="#" id="imprimirPdfBtn" class="btn btn-primary" target="_blank">Sí, imprimir</a>
            </div>
        </div>
    </div>
</div>
<style>
    .signature-line {
        border-top: 1px solid #000;
        height: 1px;
        margin: 20px auto;
        width: 80%;
    }
</style>
<script>

document.addEventListener('DOMContentLoaded', function () {

    const inputFirma = document.getElementById('firma_responsable_input');
    const previewFirma = document.getElementById('firma_responsable_preview');

    if(inputFirma){
        inputFirma.addEventListener('input', function () {
            previewFirma.textContent = inputFirma.value.trim() || '[FIRMA RESPONSABLE]';
        });
    }

});

</script>

@if(session('show_descargos_modal'))

<script>

document.addEventListener('DOMContentLoaded', function(){

    const descargoId = "{{ session('show_descargos_modal') }}";

    const imprimirBtn = document.getElementById('imprimirPdfBtn');

    if(imprimirBtn){
        imprimirBtn.href = "/faltas-disciplinarias/generar-pdf-descargos/" + descargoId;
    }

    const modalElement = document.getElementById('descargosPdfModal');

    if(modalElement){
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }

});

</script>

@endif
<x-footer />

</x-app-layout>