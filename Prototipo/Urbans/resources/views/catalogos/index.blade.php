<x-layouts::app :title="$title">
<section class="ops-page">
<div class="ops-heading"><div><p class="ops-eyebrow">ADMINISTRACIÓN / CATÁLOGOS</p><h1>{{ $title }}</h1><p>{{ $subtitle }}</p></div>@can('create', $model)<a class="ops-button" href="{{ route($catalogo.'.create') }}">+ Nueva {{ $singular }}</a>@endcan</div>
@include('catalogos.status')
<div class="ops-panel">
<form class="ops-filter" method="GET" action="{{ route($catalogo.'.index') }}"><label class="sr-only" for="buscar">Buscar en {{ $title }}</label><input id="buscar" name="q" value="{{ $q }}" placeholder="Buscar en {{ mb_strtolower($title) }}…" class="ops-search"><button class="ops-button ops-button-secondary">Buscar</button>@if($q)<a href="{{ route($catalogo.'.index') }}" class="ops-link">Limpiar</a>@endif<span class="ops-count">{{ $records->total() }} registros</span></form>
<div class="ops-table-scroll"><table class="ops-table"><thead><tr><th>Folio</th>@foreach($fields as [$label])<th>{{ $label }}</th>@endforeach<th>Acciones</th></tr></thead><tbody>
@forelse($records as $record)<tr><td class="ops-id">#{{ str_pad($record->getKey(), 3, '0', STR_PAD_LEFT) }}</td>@foreach($fields as $field => [$label, $type])<td>{{ $type === 'select' ? ($options[$field][$record->$field] ?? $record->$field) : $record->$field }}</td>@endforeach<td><div class="ops-actions"><a href="{{ route($catalogo.'.show', $record->getKey()) }}">Consultar</a>@can('update', $record)<a href="{{ route($catalogo.'.edit', $record->getKey()) }}">Editar</a>@endcan @can('delete', $record)<x-delete-action :action="route($catalogo.'.destroy', $record->getKey())" :record="$singular.' #'.$record->getKey()" :message="$catalogo === 'urban' ? 'La unidad se dará de baja y conservará su historial. No se permite si tiene viajes pendientes o en curso.' : 'Se eliminará este registro si no tiene operaciones relacionadas. ¿Confirmas la eliminación?'" />@endcan</div></td></tr>
@empty<tr><td colspan="{{ count($fields)+2 }}" class="ops-empty">No se encontraron registros.</td></tr>@endforelse
</tbody></table></div><div class="ops-pagination">{{ $records->links() }}</div></div>
<div class="ops-footnote"><span>URBANS / CENTRO DE OPERACIONES</span><span>Catálogo de {{ mb_strtolower($title) }}</span></div>
</section>
</x-layouts::app>
