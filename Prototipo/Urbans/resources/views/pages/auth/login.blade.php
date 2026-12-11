<x-layouts::auth title="Acceso">
<div class="ops-login"><p class="ops-eyebrow">CENTRO DE OPERACIONES</p><h2>Tu jornada<br>comienza aquí.</h2><p>Ingresa tus datos para continuar.</p><x-auth-session-status :status="session('status')" />
<form method="POST" action="{{ route('login.store') }}">@csrf
<div class="ops-field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nombre@empresa.com">@error('email')<p class="ops-error" role="alert">{{ $message }}</p>@enderror</div>
<div class="ops-field"><label for="password">Contraseña</label><input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Tu contraseña">@error('password')<p class="ops-error" role="alert">{{ $message }}</p>@enderror</div>
<div class="ops-login-options"><label><input type="checkbox" name="remember" @checked(old('remember'))> Mantener sesión</label>@if(Route::has('password.request'))<a href="{{ route('password.request') }}">Recuperar acceso</a>@endif</div>
<button type="submit" class="ops-button" data-test="login-button">Entrar al sistema <span>→</span></button>
</form><div class="ops-login-security"><span class="ops-dot"></span> Acceso exclusivo para personal autorizado</div></div>
</x-layouts::auth>
