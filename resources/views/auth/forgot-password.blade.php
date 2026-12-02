<x-guest-layout>
    
         <div class="login-background" >
        <div class="login-container">
            <h1 class="TITULO-H1">Restablecer contraseña</h1>
            <img src="{{ asset('images/logo.png') }}" style="width: 30%" alt="Logo" class="login-logo"><br>
            <hr> <!-- Línea divisora -->

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />
        <h3 >Ingrese el correo institucional para recuperar la contraseña  </h3><br><br>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo Institucional')" /><br>
            <x-text-input id="email" class="login-input" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div><br><br>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Enviar Correo ') }}
            </x-primary-button>
        </div>
    </form> <br> <button class="btn btn-warning btn-sm" onclick="window.location='{{ url()->previous() }}'" style="margin-bottom: 5px !important; background:#ab4d1a;">
                <i class="fas fa-edit"></i> Cancelar
            </button><br>
        </div>
       
         </div>
</x-guest-layout>
