<!DOCTYPE html>
<html lang="es">
<head>@include('partials.head')</head>
<body class="ops-shell">
<a href="#contenido" class="ops-skip">Saltar al contenido</a>
<aside class="ops-sidebar">
<a class="ops-brand" href="{{ route('dashboard') }}"><span class="ops-mark">u.</span><span>urbans<small>CENTRO DE OPERACIONES</small></span></a>
<div class="ops-workspace"><span class="ops-dot"></span>Santa Catarina Juquila<small>Transporte y paquetería</small></div>
<nav aria-label="Navegación principal">
@php
$admin = auth()->user()->hasAnyRole(['admin','gerente']);
$groups = [
'OPERACIÓN' => [['dashboard','Inicio','01'],['venta.index','Venta de boletos','02'],['venta.paquetes','Paquetería','03'],['corrida.index','Corridas','04']],
'ADMINISTRACIÓN' => [['ruta.index','Rutas','05'],['cliente.index','Clientes','06'],['urban.index','Unidades','07'],['socio.index','Socios','08'],['sucursal.index','Sucursales','09']],
'ANÁLISIS' => [['reportes.index','Reportes','10']]
];
@endphp
@foreach($groups as $group => $links)<p class="ops-nav-label">{{ $group }}</p>
@foreach($links as [$name,$label,$number])
@if(($admin || !in_array($name,['socio.index','reportes.index'])) && (!auth()->user()->hasRole('chofer') || $name === 'dashboard'))
@php($active = $name === 'venta.paquetes' ? request()->routeIs('venta.paquetes') || (request()->routeIs('comprobantes.*') && request('tipo') === 'paquetes') : ($name === 'venta.index' ? (request()->routeIs('venta.*') && !request()->routeIs('venta.paquetes')) || (request()->routeIs('comprobantes.*') && request('tipo') !== 'paquetes') : request()->routeIs(strtok($name,'.').'.*')))
<a href="{{ route($name) }}" class="ops-nav-link {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif><span>{{ $number }}</span>{{ $label }}<b>↗</b></a>
@endif
@endforeach @endforeach
@if(auth()->user()->hasRole('admin'))<a href="{{ route('usuario.index') }}" class="ops-nav-link"><span>11</span>Usuarios<b>↗</b></a>@endif
@if(auth()->user()->hasRole('chofer'))<a href="{{ route('chofer.mi-corrida') }}" class="ops-nav-link">Mi próxima corrida →</a>@endif
</nav>
<div class="ops-sidebar-bottom"><span>OAXACA · MÉXICO</span><p>Cada destino comienza<br>con una buena operación.</p></div>
</aside>
<div class="ops-main-wrap">
<header class="ops-topbar"><div class="ops-location"><span class="ops-dot"></span>{{ auth()->user()->sucursal?->nombre ?? 'Panel general' }}<span class="ops-divider">/</span><span>Operación</span></div><div class="ops-topbar-right"><span class="ops-date">{{ now()->locale('es')->isoFormat('D MMM YYYY') }}</span><a href="{{ route('profile.edit') }}" class="ops-user" aria-label="Perfil de {{ auth()->user()->name }}"><span>{{ auth()->user()->initials() }}</span><b>{{ auth()->user()->name }}</b></a><form method="POST" action="{{ route('logout') }}">@csrf<button class="ops-logout" type="submit" aria-label="Cerrar sesión" data-test="logout-button">Salir ↗</button></form></div></header>
<details class="ops-mobile-menu"><summary>Menú de navegación</summary><nav>@foreach($groups as $links)@foreach($links as [$name,$label])@if(($admin || !in_array($name,['socio.index','reportes.index'])) && (!auth()->user()->hasRole('chofer') || $name === 'dashboard'))<a href="{{ route($name) }}">{{ $label }}</a>@endif @endforeach @endforeach @if(auth()->user()->hasRole('admin'))<a href="{{ route('usuario.index') }}">Usuarios</a>@endif @if(auth()->user()->hasRole('chofer'))<a href="{{ route('chofer.mi-corrida') }}">Mi próxima corrida</a>@endif</nav></details>
<main id="contenido" class="ops-content">{{ $slot }}</main>
</div>
@fluxScripts
@persist('toast')<flux:toast />@endpersist
</body>
</html>
