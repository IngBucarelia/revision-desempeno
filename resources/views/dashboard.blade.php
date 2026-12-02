<x-app-layout>

<link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
<link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

<x-appbar />

<div class="contenedor-dashboard">

    {{-- SIDEBAR --}}
    <x-sidebar />

    {{-- CONTENIDO --}}
    <div class="dashboard-content">

        {{-- HERO --}}
        <div class="hero-dashboard">

            <div class="hero-overlay"></div>

            <div class="hero-content">

                <span class="hero-badge">
                    SISTEMA CORPORATIVO
                </span>

                <h1>
                    Revisión de Desempeño
                </h1>

                <p>
                    Plataforma integral para la gestión disciplinaria,
                    evaluaciones de desempeño y administración del talento humano.
                </p>

            </div>

        </div>

        {{-- GRID --}}
        <div class="dashboard-grid">

            {{-- REVISIONES --}}
            @if(auth()->user()->role_id == 10 || auth()->user()->role_id == 1 || auth()->user()->role_id == 11 || auth()->user()->role_id == 12 || auth()->user()->role_id == 13)

            <div class="dashboard-card">

                <div class="card-top">

                    <div class="card-icon">
                        📋
                    </div>

                    <span class="status-card">
                        ACTIVO
                    </span>

                </div>

                <img src="{{ asset('images/revisiondesempeno.png') }}"
                     class="card-image"
                     alt="Revision">

                <div class="card-body">

                    <h3>
                        Revisión de Desempeño
                    </h3>

                    <p>
                        Gestión de evaluaciones, seguimiento y aprobación de desempeño.
                    </p>

                </div>

                <a href="{{ route('RevisionDesempeno') }}"
                   class="card-button">

                    Ingresar al módulo

                </a>

            </div>

            @endif

            {{-- FALTAS --}}
            @if(auth()->user()->role_id == 10 || auth()->user()->role_id == 9 || auth()->user()->role_id == 1 || auth()->user()->role_id == 11 || auth()->user()->role_id == 12|| auth()->user()->role_id == 13)

            <div class="dashboard-card">

                <div class="card-top">

                    <div class="card-icon">
                        ⚠️
                    </div>

                    <span class="status-card warning">
                        PROCESOS
                    </span>

                </div>

                <img src="{{ asset('images/llamados.jpg') }}"
                     class="card-image"
                     alt="Faltas">

                <div class="card-body">

                    <h3>
                        Faltas Disciplinarias
                    </h3>

                    <p>
                        Administración y control de procesos disciplinarios internos.
                    </p>

                </div>

                <a href="{{ route('FaltasDisciplinarias') }}"
                   class="card-button">

                    Ingresar al módulo

                </a>

            </div>

            {{-- RECORDATORIOS --}}
            <div class="dashboard-card">

                <div class="card-top">

                    <div class="card-icon">
                        📨
                    </div>

                    <span class="status-card info">
                        CONTROL
                    </span>

                </div>

                <img src="{{ asset('images/recordatorios.jpg') }}"
                     class="card-image"
                     alt="Recordatorios">

                <div class="card-body">

                    <h3>
                        Recordatorios y Llamados
                    </h3>

                    <p>
                        Gestión de notificaciones, llamados de atención y seguimientos.
                    </p>

                </div>

                <a href="{{ route('llamados_atencion.index') }}"
                   class="card-button">

                    Ingresar al módulo

                </a>

            </div>

            @endif

            {{-- EMPLEADOS --}}
            @if (auth()->user()->role_id == 1 || auth()->user()->role_id == 2)

            <div class="dashboard-card">

                <div class="card-top">

                    <div class="card-icon">
                        👥
                    </div>

                    <span class="status-card success">
                        PERSONAL
                    </span>

                </div>

                <img src="{{ asset('images/colaboradores.jpg') }}"
                     class="card-image"
                     alt="Usuarios">

                <div class="card-body">

                    <h3>
                        Colaboradores y Empleados
                    </h3>

                    <p>
                        Administración integral de colaboradores y empleados activos.
                    </p>

                </div>

                <a href="{{ route('EmpleadosColaboradores') }}"
                   class="card-button">

                    Ingresar al módulo

                </a>

            </div>

            @endif

        </div>

    </div>

</div>

<x-footer />

</x-app-layout>

<style>

/* =========================================
   CONTENEDOR GENERAL
========================================= */

.contenedor-dashboard{

    display:flex;

    min-height:100vh;
}

/* =========================================
   CONTENIDO
========================================= */

.dashboard-content{

    flex:1;

    padding:30px;

    background:transparent !important;
}

/* =========================================
   HERO
========================================= */

.hero-dashboard{

    position:relative;

    overflow:hidden;

    border-radius:28px;

    padding:50px;

    margin-bottom:35px;

    background:
    linear-gradient(
        135deg,
        rgba(8,18,8,0.92),
        rgba(15,30,15,0.92)
    );

    border:
    1px solid rgba(88,255,88,0.06);

    backdrop-filter:blur(10px);

    box-shadow:
    0 10px 35px rgba(0,0,0,0.35);
}

.hero-overlay{

    position:absolute;

    inset:0;

    background:
    radial-gradient(
        circle at top right,
        rgba(65,160,65,0.18),
        transparent 40%
    );
}

.hero-content{

    position:relative;

    z-index:2;
}

.hero-badge{

    display:inline-block;

    padding:10px 18px;

    border-radius:30px;

    margin-bottom:18px;

    background:
    rgba(88,255,88,0.10);

    color:#9dff9d;

    font-size:12px;

    font-weight:700;

    letter-spacing:1px;
}

.hero-dashboard h1{

    color:white;

    font-size:42px;

    font-weight:800;

    margin-bottom:15px;
}

.hero-dashboard p{

    max-width:700px;

    color:#b7c7b7;

    font-size:16px;

    line-height:1.7;
}

/* =========================================
   GRID
========================================= */

.dashboard-grid{

    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(320px,1fr));

    gap:28px;
}

/* =========================================
   CARDS
========================================= */

.dashboard-card{

    border-radius:26px;

    overflow:hidden;

    background:
    linear-gradient(
        180deg,
        rgba(13,25,13,0.96),
        rgba(8,15,8,0.96)
    );

    border:
    1px solid rgba(255,255,255,0.04);

    box-shadow:
    0 12px 28px rgba(0,0,0,0.35);

    transition:.35s;
}

.dashboard-card:hover{

    transform:
    translateY(-6px);

    border-color:
    rgba(88,255,88,0.16);

    box-shadow:
    0 18px 35px rgba(0,0,0,0.45);
}

/* =========================================
   CARD TOP
========================================= */

.card-top{

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:20px 22px;
}

.card-icon{

    width:55px;

    height:55px;

    border-radius:16px;

    display:flex;

    align-items:center;

    justify-content:center;

    font-size:24px;

    background:
    linear-gradient(
        135deg,
        #1f471f,
        #102710
    );
}

.status-card{

    padding:8px 14px;

    border-radius:30px;

    font-size:11px;

    font-weight:700;

    letter-spacing:.5px;

    background:
    rgba(88,255,88,0.12);

    color:#8fff8f;
}

.status-card.warning{

    background:
    rgba(255,193,7,0.12);

    color:#ffd76f;
}

.status-card.info{

    background:
    rgba(13,110,253,0.14);

    color:#87b7ff;
}

.status-card.success{

    background:
    rgba(25,135,84,0.16);

    color:#7dffb0;
}

/* =========================================
   IMAGE
========================================= */

.card-image{

    width:100%;

    height:220px;

    object-fit:cover;

    border-top:
    1px solid rgba(255,255,255,0.03);

    border-bottom:
    1px solid rgba(255,255,255,0.03);
}

/* =========================================
   BODY
========================================= */

.card-body{

    padding:24px;
}

.card-body h3{

    color:white;

    font-size:24px;

    margin-bottom:12px;

    font-weight:700;
}

.card-body p{

    color:#b9c7b9;

    line-height:1.7;

    font-size:14px;
}

/* =========================================
   BOTON
========================================= */

.card-button{

    display:flex;

    align-items:center;

    justify-content:center;

    text-decoration:none;

    height:58px;

    color:white;

    font-weight:700;

    background:
    linear-gradient(
        90deg,
        #245224,
        #173517
    );

    transition:.3s;
}

.card-button:hover{

    color:white;

    background:
    linear-gradient(
        90deg,
        #2f6b2f,
        #1d471d
    );
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:768px){

    .dashboard-content{

        padding:20px;
    }

    .hero-dashboard{

        padding:30px;
    }

    .hero-dashboard h1{

        font-size:30px;
    }

}

</style>