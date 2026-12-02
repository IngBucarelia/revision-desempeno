<x-guest-layout>

         <div class="login-background" >
        <div class="login-container">
            <h1 class="TITULO-H1">Restablecer contraseña</h1>
            <img src="{{ asset('images/logo.png') }}" style="width: 30%" alt="Logo" class="login-logo"><br>
            <hr> <!-- Línea divisora -->

          
        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div class="mb-3">
                <label>Correo institucional</label><br>
                <input type="email" name="email" id="email" class="login-input" required>
            </div><br>

            <div class="mb-3">
                <label>Nueva contraseña</label><br>
                <input type="password" name="password" class="login-input" required>
            </div><br>

            <div class="mb-3">
                <label>Confirmar contraseña</label><br>
                <input type="password" name="password_confirmation" class="login-input" required>
            </div><br><br>

            <button class="btn btn-success">Restablecer</button>
        </form>
    </div>
         </div>
    </div>
</x-guest-layout>
