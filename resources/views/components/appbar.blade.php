<div class="appbar">

    <div class="appbar-left">

        <img 
            src="{{ asset('images/logo.png') }}" 
            alt="Logo" 
            class="logo-appbar"
        >

    </div>

    <div class="appbar-center">

        @if(session('success'))

            <div class="success-alert">
                <i class="fas fa-check-circle"></i>
                {{ session('success') }}
            </div>

        @endif

    </div>

    <div class="appbar-right">

        <div class="user-info">

            <span class="user-name">
                {{ Auth::user()->name }}
            </span>

            <span class="user-role">
                {{ Auth::user()->role->nombre ?? 'Sin rol' }}
            </span>

        </div>

    </div>

</div>

<style>
    /* =========================================
   APPBAR EMPRESARIAL
========================================= */

.appbar{

    width:100% !important;

    min-height:75px;

    display:flex !important;

    align-items:center !important;

    justify-content:space-between !important;

    padding:0 25px !important;

    position:sticky;

    top:0;

    z-index:9999;

    /* FONDO FIJO EMPRESARIAL */
    background:#0f1d0f !important;

    background-image:
    linear-gradient(
        90deg,
        #0b140b 0%,
        #132313 50%,
        #0b140b 100%
    ) !important;

    border-bottom:
    1px solid rgba(80,255,80,0.10) !important;

    box-shadow:
    0 4px 18px rgba(0,0,0,0.45) !important;

    backdrop-filter:none !important;
}

/* evita transparencias heredadas */
.appbar *{
    background-color:transparent;
}

/* =========================================
   LOGO
========================================= */

.logo-appbar{

    width:170px;

    object-fit:contain;

    filter:
    drop-shadow(0 2px 4px rgba(0,0,0,0.5));
}

/* =========================================
   USER INFO
========================================= */

.user-info{

    display:flex;

    flex-direction:column;

    align-items:flex-end;

    padding:10px 16px;

    border-radius:14px;

    background:
    linear-gradient(
        135deg,
        #182918,
        #101810
    ) !important;

    border:
    1px solid rgba(90,255,90,0.08);

    box-shadow:
    0 4px 12px rgba(0,0,0,0.35);
}

.user-name{

    color:#ffffff;

    font-size:14px;

    font-weight:700;
}

.user-role{

    color:#a7c5a7;

    font-size:12px;

    margin-top:2px;
}

/* =========================================
   ALERTA
========================================= */

.success-alert{

    display:flex;

    align-items:center;

    gap:10px;

    padding:10px 18px;

    border-radius:14px;

    background:
    linear-gradient(
        135deg,
        #1d4d1d,
        #143614
    ) !important;

    border:
    1px solid #2d6b2d;

    color:#d9ffd9;

    font-weight:600;
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:768px){

    .appbar{

        flex-direction:column;

        padding:12px;

        gap:12px;
    }

    .logo-appbar{

        width:140px;
    }

}

Y MUY IM

/* =========================================
   SECCIONES
========================================= */

.appbar-left,
.appbar-center,
.appbar-right{

    display:flex;

    align-items:center;
}

.appbar-center{

    flex:1;

    justify-content:center;
}

.appbar-right{

    justify-content:flex-end;
}

/* =========================================
   LOGO
========================================= */

.logo-appbar{

    width:170px;

    object-fit:contain;

    filter:
    drop-shadow(0 2px 4px rgba(0,0,0,0.4));
}

/* =========================================
   USER INFO
========================================= */

.user-info{

    display:flex;

    flex-direction:column;

    align-items:flex-end;

    padding:10px 16px;

    border-radius:14px;

    background:
    linear-gradient(
        135deg,
        #162516,
        #101810
    );

    border:
    1px solid #294529;

    box-shadow:
    0 4px 10px rgba(0,0,0,0.25);
}

.user-name{

    color:#ffffff;

    font-size:14px;

    font-weight:700;
}

.user-role{

    color:#a9c9a9;

    font-size:12px;

    margin-top:2px;
}

/* =========================================
   ALERT SUCCESS
========================================= */

.success-alert{

    display:flex;

    align-items:center;

    gap:10px;

    padding:10px 18px;

    border-radius:14px;

    background:
    linear-gradient(
        135deg,
        #1d4d1d,
        #143614
    );

    border:
    1px solid #2d6b2d;

    color:#d9ffd9;

    font-weight:600;

    box-shadow:
    0 4px 12px rgba(0,0,0,0.25);
}

/* =========================================
   MODALES BOOTSTRAP
========================================= */

.modal-content{

    border-radius:18px !important;

    border:none !important;

    overflow:hidden;
}

.modal-header{

    background:#132213;

    color:white;
}

.modal-body{

    background:#f5f5f5;
}

.modal-footer{

    background:#f1f1f1;
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:768px){

    .appbar{

        padding:10px 15px;

        height:auto;

        flex-direction:column;

        gap:12px;
    }

    .logo-appbar{

        width:140px;
    }

    .user-info{

        align-items:center;
    }

}
</style>