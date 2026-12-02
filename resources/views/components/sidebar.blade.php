<link rel="stylesheet" href="{{ asset('css/estilos.css') }}">


<div class="sidebar">
    <h1 class="sidebar-title-fixed">
    Sistema <br>
    Revisión <br>
    Desempeño
</h1>
    <hr>

    <div class="accordion-wrapper">

        <div class="accordion">
            <div class="accordion-label" onclick="toggleAccordion(this)">Inicio</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('dashboard') }}">Ir a Inicio</a></li>
            </div>
            
        </div>

        <div class="accordion">
             @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2 || auth()->user()->role_id == 13 || auth()->user()->role_id == 9 || auth()->user()->role_id == 10|| auth()->user()->role_id == 11|| auth()->user()->role_id == 12)
            <div class="accordion-label" onclick="toggleAccordion(this)">Revisión <br>Desempeño</div>
            <div class="accordion-content">
                @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2|| auth()->user()->role_id == 12)
                <li><a class="ul_slider_text" href="{{ route('revision_desempeno.index') }}">Ver Lista</a></li>
                <li><a class="ul_slider_text" href="{{ route('revision_desempeno.create') }}">Crear Nuevo</a></li>
                @endif

                @auth
                    @if(auth()->user()->role_id == 2 || auth()->user()->role_id == 1 || auth()->user()->role_id == 12)
                        <li><a class="ul_slider_text" href="{{ route('revision_desempeno.lista.gh') }}">Pendientes GH</a></li>
                    @endif
                    @if(auth()->user()->role_id == 3 || auth()->user()->role_id == 12 || auth()->user()->role_id == 11 || auth()->user()->role_id == 13 || auth()->user()->role_id == 1)
                        <li><a class="ul_slider_text" href="{{ route('revision_desempeno.lista.sst') }}">Pendientes SST</a></li>
                    @endif
                    @if(auth()->user()->role_id == 10 || auth()->user()->role_id == 1|| auth()->user()->role_id == 13|| auth()->user()->role_id == 12 || auth()->user()->role_id == 2)
                        <li><a class="ul_slider_text" href="{{ route('revision_desempeno.lista.jefe') }}">Pendientes Jefe</a></li>
                    @endif
                    @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 12)
                        <li><a class="ul_slider_text" href="{{ route('revision_desempeno.lista.gerencia') }}">Revisa gerencia</a></li>
                    @endif
                @endauth

                @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2 || auth()->user()->role_id == 12)
                    <li><a class="ul_slider_text" href="{{ route('revision_desempeno.lista.terminados') }}">Si Cumple</a></li>
                    <li><a class="ul_slider_text" href="{{ route('revision_desempeno.lista.terminadosNo') }}">No Cumple</a></li>
                    <li><a class="ul_slider_text" href="{{ route('revision_desempeno.movimiento_revision') }}">Movimientos</a></li>
                    <li><a class="ul_slider_text" href="{{ route('revision_desempeno.reporte') }}">Busqueda por Filtros</a></li>
                    
                @endif
                @endif
               @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2)
               <li class="menu-item">
                    <form action="{{ route('revision.enviar.recordatorios') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-recordatorio-pro">
    
                            <span class="icono-btn">
                                📧
                            </span>

                            <span class="texto-btn">
                                Enviar recordatorio
                                <small>Revisiones pendientes</small>
                            </span>

                        </button>
                    </form>
                </li>
                
      
             @endif

        
            </div>
        </div>
        <div class="accordion-content">
                <li >
                    
                </li>

        </div>
        
        @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 12 || auth()->user()->role_id == 2 || auth()->user()->role_id == 9 || auth()->user()->role_id == 10|| auth()->user()->role_id == 11|| auth()->user()->role_id == 13)

        <div class="accordion">
            <div class="accordion-label" onclick="toggleAccordion(this)">Faltas <br>Disciplinarias</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.create') }}">Crear Nuevo</a></li>

                @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2  )
                <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.index') }}">Por Gestionar</a></li>
                <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.buscar') }}">Buscar</a></li>
                <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.movimiento_faltas') }}">Historial</a></li>
                <li><a href="/procesos/importar">Importar CSV</a></li>
                 @endif
                 @if(auth()->user()->role_id == 1|| auth()->user()->role_id == 2 )
                <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.enDescargos') }}">En Descargos</a></li>
                 <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.pordesicion') }}">Por Tomar desición</a></li>
                 <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.primeraDesicion') }}">Primera Desición</a></li>
                 <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.apelacion') }}">En Apelación</a></li>
                 <li><a class="ul_slider_text" href="{{ route('faltas_disciplinarias.gestionados') }}">Desición Final</a></li>
                 <li><a class="ul_slider_text" href="{{ route('faltas.reporte') }}">Busqueda por Filtros</a></li>
                
                @endif
            </div>
        </div>
        @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 12 || auth()->user()->role_id == 2 || auth()->user()->role_id == 9 || auth()->user()->role_id == 10|| auth()->user()->role_id == 11|| auth()->user()->role_id == 13)
        <div class="accordion">
            <div class="accordion-label" onclick="toggleAccordion(this)">llamados <br> Recordatorios</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('llamados_atencion.create') }}">Crear Nuevo</a></li>
                 @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2 )
                <li><a class="ul_slider_text" href="{{ route('llamados_atencion.index') }}">Ver Lista</a></li>
                <li><a class="ul_slider_text" href="{{ route('llamados_atencion.buscar') }}">Buscar</a></li>
                
                <li><a class="ul_slider_text" href="{{ route('llamados_atencion.movimiento_llamados') }}">Historial</a></li>
                <li><a href="/llamados/importar">Importar CSV</a></li>
                <li><a class="ul_slider_text" href="{{ route('llamados.reporte') }}">Busqueda por Filtros</a></li>
                @endif
            </div>
            @endif
        </div>
        @endif
         @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 2 || auth()->user()->role_id == 12)
        
        <div class="accordion">
            @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 12 )
            <div class="accordion-label" onclick="toggleAccordion(this)">Zona <br>Gestación</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('gestacion.index') }}">
                        <i class="fas fa-file-signature"></i>Ver Lista
                    </a></li>
                <li><a class="ul_slider_text" href="{{ route('gestacion.create') }}">Registrar</a></li>
                 
            </div>
             @endif
        </div>
        <div class="accordion">
            @if(auth()->user()->role_id == 1 || auth()->user()->role_id == 12 )
            <div class="accordion-label" onclick="toggleAccordion(this)">Novedades <br> Contrato</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('novedades_contrato.index') }}">
                        <i class="fas fa-file-signature"></i>Ver Lista
                    </a></li>
                <li><a class="ul_slider_text" href="{{ route('novedades_contrato.movimiento_novedades') }}">Movimientos</a></li>
                 
            </div>
             @endif
        </div>

        <div class="accordion">
            <div class="accordion-label" onclick="toggleAccordion(this)">Otros <br>Si</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('otrosis.index') }}">Ver Lista</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('otrosi.movimientos') }}">
                        <i class="fas fa-history"></i> Movimientos Otrosí
                    </a>
                </li>

                
                 
            </div>
        </div>

        <div class="accordion">
            <div class="accordion-label" onclick="toggleAccordion(this)">Empleados</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('empleado.perfil') }}">Mi Perfil</a></li>
                <li><a class="ul_slider_text" href="{{ route('empleados.porRol') }}">Empleado por Rol</a></li>
                <li><a class="ul_slider_text" href="{{ route('empleados.index') }}">Ver Lista</a></li>
                <li><a class="ul_slider_text" href="{{ route('empleados.create') }}">Agregar Nuevo</a></li>
                <li><a class="ul_slider_text" href="/empleados/importar">Importar</a></li>
                <li><a class="ul_slider_text" href="{{ route('prorrogas.index') }}">Prorrogas</a></li>
                <li><a class="ul_slider_text" href="{{ route('inasistencias.index') }}">Inasistencias</a></li>
                <li><a class="ul_slider_text" href="{{ route('suspensiones.index') }}">Suspenciones</a></li>
            </div>
        </div>
        <div class="accordion">
            <div class="accordion-label" onclick="toggleAccordion(this)">Colaboradores</div>
            <div class="accordion-content">
                <li><a class="ul_slider_text" href="{{ route('usuarios.index') }}">Ver Lista</a></li>
                <li><a class="ul_slider_text" href="{{ route('register') }}">Agregar Nuevo</a></li>
            </div>
        </div>
        @endif

    </div><br>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
    </form>
    <hr><br><br>

    <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
       class="block p-2 hover:bg-red-700 text-center bg-red-600 rounded"
       style="margin-bottom: 5px !important; background:#ab4d1a; color: aliceblue">
       🔚 Salir del Sistema
    </a>
</div>

<script>

    function toggleAccordion(element) {

        const accordion = element.parentElement;
        const content = accordion.querySelector('.accordion-content');
        const arrow = accordion.querySelector('.arrow');

        document.querySelectorAll('.accordion-content').forEach(item => {

            if(item !== content){
                item.classList.remove('open');
            }

        });

        document.querySelectorAll('.arrow').forEach(item => {

            if(item !== arrow){
                item.classList.remove('rotate');
            }

        });

        content.classList.toggle('open');
        arrow.classList.toggle('rotate');
    }

    function filtrarMenu() {

        let input = document.getElementById("menuSearch");
        let filter = input.value.toLowerCase();

        let accordions = document.querySelectorAll(".accordion");

        accordions.forEach(acc => {

            let text = acc.innerText.toLowerCase();

            if(text.includes(filter)){
                acc.style.display = "";
            }else{
                acc.style.display = "none";
            }

        });

    }

</script>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

/* =====================================
   SIDEBAR PRINCIPAL
===================================== */

.sidebar{

    width:290px;
    min-width:290px;

    height:100vh;

    position:sticky;
    top:0;

    overflow-y:auto;
    overflow-x:hidden;

    padding:20px 14px;

    display:flex;
    flex-direction:column;
    justify-content:space-between;

    /* COLOR EMPRESARIAL FIJO */
    background:#0b140b !important;

    background:
    linear-gradient(
        180deg,
        #0b140b 0%,
        #101c10 35%,
        #132413 70%,
        #0a120a 100%
    ) !important;

    border-right:1px solid #1d3b1d;

    box-shadow:
    8px 0 25px rgba(0,0,0,0.45);

    z-index:9999;

    isolation:isolate;
}

.sidebar-title-fixed{

    position:relative;

    z-index:10000;

    color:#ffffff !important;

    font-size:20px !important;

    font-weight:800;

    line-height:1.35;

    letter-spacing:.5px;

    margin-bottom:18px;

    text-shadow:
    0 2px 8px rgba(0,0,0,0.90);

    opacity:1 !important;

    filter:none !important;

    mix-blend-mode:normal !important;

    isolation:isolate;
}

/* evita que efectos pasen encima */
.sidebar::before{

    z-index:0;
}

.sidebar *{

    position:relative;

    z-index:1;
}

/* =====================================
   SCROLLBAR
===================================== */

.sidebar::-webkit-scrollbar{
    width:6px;
}

.sidebar::-webkit-scrollbar-track{
    background:#101810;
}

.sidebar::-webkit-scrollbar-thumb{

    background:
    linear-gradient(
        180deg,
        #2d6d2d,
        #173917
    );

    border-radius:20px;
}

/* =====================================
   TITULO
===================================== */

.subTITULO-H1{

    color:#ffffff;

    font-weight:800;

    line-height:1.3;

    letter-spacing:.5px;

    margin-bottom:15px;

    text-shadow:
    0 2px 5px rgba(0,0,0,0.4);
}

.sidebar hr{

    border:none;

    height:1px;

    background:#213321;

    margin:15px 0;
}

/* =====================================
   ACORDEONES
===================================== */

.accordion{

    margin-bottom:14px;

    border-radius:16px;

    overflow:hidden;

    background:#132013;

    border:1px solid #1d351d;

    box-shadow:
    0 5px 15px rgba(0,0,0,0.25);

    transition:all .25s ease;
}

.accordion:hover{

    transform:translateY(-2px);

    border-color:#2d5f2d;

    box-shadow:
    0 10px 20px rgba(0,0,0,0.35);
}

/* =====================================
   TITULOS
===================================== */

.accordion-label{

    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:17px 16px;

    cursor:pointer;

    color:#ffffff;

    font-weight:700;

    font-size:14px;

    letter-spacing:.3px;

    background:
    linear-gradient(
        90deg,
        #1a351a,
        #132713
    );

    transition:all .25s ease;
}

.accordion-label:hover{

    background:
    linear-gradient(
        90deg,
        #224422,
        #173317
    );
}

/* =====================================
   CONTENIDO
===================================== */

.accordion-content{

    max-height:0;

    overflow:hidden;

    transition:
    max-height .4s ease,
    padding .3s ease;

    background:#101810;
}

.accordion-content.open{

    max-height:1000px;

    padding:10px;
}

.accordion-content li{

    list-style:none;

    margin-bottom:8px;
}

/* =====================================
   LINKS
===================================== */

.ul_slider_text{

    display:flex;
    align-items:center;

    text-decoration:none;

    color:#f3f3f3;

    padding:12px 14px;

    border-radius:12px;

    font-size:14px;

    font-weight:500;

    background:#162216;

    border:1px solid transparent;

    transition:all .25s ease;
}

.ul_slider_text:hover{

    background:
    linear-gradient(
        90deg,
        #245224,
        #1a3f1a
    );

    transform:translateX(5px);

    border-color:#356335;

    box-shadow:
    0 4px 10px rgba(0,0,0,0.25);
}

/* =====================================
   BOTON RECORDATORIO
===================================== */

.btn-recordatorio{

    width:100%;

    border:none;

    padding:13px;

    border-radius:14px;

    cursor:pointer;

    font-weight:700;

    color:white;

    margin-top:10px;

    background:
    linear-gradient(
        135deg,
        #c57d18,
        #944215
    );

    transition:.25s ease;
}

.btn-recordatorio:hover{

    transform:translateY(-2px);

    opacity:.95;
}

/* =====================================
   BOTON SALIR
===================================== */

.sidebar a.block{

    background:
    linear-gradient(
        135deg,
        #a43b2d,
        #7c261b
    ) !important;

    color:white !important;

    border:none;

    border-radius:12px;

    font-weight:700;

    transition:.25s ease;
}

.sidebar a.block:hover{

    transform:translateY(-2px);

    opacity:.95;
}

/* =====================================
   TEXTO GENERAL
===================================== */

.sidebar,
.accordion-label,
.ul_slider_text{

    text-shadow:
    0 1px 2px rgba(0,0,0,0.4);
}

/* =====================================
   RESPONSIVE
===================================== */

@media(max-width:991px){

    .sidebar{

        width:100%;
        min-width:100%;

        height:auto;

        position:relative;
    }

}

/* =========================================
   BOTON RECORDATORIO EMPRESARIAL
========================================= */

.btn-recordatorio-pro{

    width:100%;

    min-height:68px;

    border:none;

    border-radius:18px;

    display:flex;

    align-items:center;

    justify-content:flex-start;

    gap:14px;

    padding:14px 18px;

    cursor:pointer;

    position:relative;

    overflow:hidden;

    background:
    linear-gradient(
        135deg,
        #b96a14 0%,
        #8a4315 100%
    );

    color:white;

    font-weight:700;

    transition:all .3s ease;

    box-shadow:
    0 8px 20px rgba(0,0,0,0.30);

    border:
    1px solid rgba(255,255,255,0.08);
}

/* EFECTO BRILLO */

.btn-recordatorio-pro::before{

    content:"";

    position:absolute;

    top:0;
    left:-120px;

    width:100px;
    height:100%;

    background:
    linear-gradient(
        90deg,
        transparent,
        rgba(255,255,255,0.18),
        transparent
    );

    transform:skewX(-20deg);

    transition:.6s;
}

.btn-recordatorio-pro:hover::before{

    left:120%;
}

/* HOVER */

.btn-recordatorio-pro:hover{

    transform:
    translateY(-3px);

    box-shadow:
    0 12px 28px rgba(0,0,0,0.40);

    background:
    linear-gradient(
        135deg,
        #cc7919,
        #9a4c19
    );
}

/* ICONO */

.icono-btn{

    width:42px;
    height:42px;

    min-width:42px;

    border-radius:12px;

    display:flex;

    align-items:center;

    justify-content:center;

    background:
    rgba(255,255,255,0.12);

    font-size:20px;

    backdrop-filter:blur(4px);
}

/* TEXOS */

.texto-btn{

    display:flex;

    flex-direction:column;

    align-items:flex-start;

    line-height:1.2;

    font-size:15px;
}

.texto-btn small{

    font-size:12px;

    color:
    rgba(255,255,255,0.78);

    font-weight:500;

    margin-top:2px;
}

</style>