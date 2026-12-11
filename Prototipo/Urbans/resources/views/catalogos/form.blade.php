<x-layouts::app :title="($editing ? 'Editar ' : 'Nueva ').$singular">
<section class="ops-page"><a href="{{ route($catalogo.'.index') }}" class="ops-link">← Volver a {{ mb_strtolower($title) }}</a>
<div class="ops-heading"><div><p class="ops-eyebrow">CATÁLOGOS / {{ mb_strtoupper($title) }}</p><h1>{{ $editing ? 'Editar' : 'Nueva' }} {{ $singular }}</h1><p>Completa la información del registro.</p></div><span class="ops-tag">{{ $editing ? 'Edición' : 'Nuevo registro' }}</span></div>
@include('catalogos.status')
<form class="ops-panel ops-form-panel" method="POST" action="{{ $editing ? route($catalogo.'.update', $record->getKey()) : route($catalogo.'.store') }}">@csrf @if($editing) @method('PUT') @endif
<div class="ops-section-title"><span>01</span><div><h2>Información de {{ $singular }}</h2><p>Los campos marcados con * son obligatorios.</p></div></div><div class="ops-form-grid">
@foreach($fields as $field => [$label, $type])
@php($required = !in_array($field, $optional ?? ['apellido_materno']))
<div class="ops-field"><label for="{{ $field }}">{{ $label }}{{ $required ? ' *' : ' (opcional)' }}</label>
@if($type === 'select')<select id="{{ $field }}" name="{{ $field }}" @required($required) @error($field) aria-invalid="true" aria-describedby="error-{{ $field }}" @enderror><option value="">Seleccionar…</option>@foreach($options[$field] as $value => $text)<option value="{{ $value }}" @selected((string) old($field, $record->$field) === (string) $value)>{{ $text }}</option>@endforeach</select>
@else<input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $record->$field) }}" @required($required) @if($type === 'number') step="{{ $field === 'numero_asientos' ? '1' : '0.01' }}" min="{{ $field === 'numero_asientos' ? '5' : '0' }}" @if($field === 'numero_asientos') max="60" @endif @endif maxlength="125" @error($field) aria-invalid="true" aria-describedby="error-{{ $field }}" @enderror>
@endif @error($field)<p id="error-{{ $field }}" class="ops-error">{{ $message }}</p>@enderror</div>@endforeach</div>
<div class="ops-form-footer"><a class="ops-button ops-button-secondary" href="{{ route($catalogo.'.index') }}">Cancelar</a><button class="ops-button" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear '.$singular }} →</button></div></form></section>
</x-layouts::app>
