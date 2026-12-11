@props(['action', 'record', 'message' => 'Esta acción eliminará el registro. ¿Deseas continuar?', 'blocked' => null])
<div class="ops-delete-action" x-data>
    <button type="button" class="ops-delete-button" data-delete-action @disabled($blocked) @if(!$blocked) @click="$refs.confirmacion.showModal()" @endif aria-label="Eliminar {{ $record }}{{ $blocked ? '. '.$blocked : '' }}">Eliminar</button>
    @if($blocked)
        <small class="ops-delete-reason">{{ $blocked }}</small>
    @else
        <dialog x-ref="confirmacion" class="ops-delete-dialog" aria-label="Confirmar eliminación de {{ $record }}">
            <form method="POST" action="{{ $action }}">
                @csrf
                @method('DELETE')
                <h2>Eliminar {{ $record }}</h2>
                <p>{{ $message }}</p>
                <div class="ops-form-footer">
                    <button type="button" class="ops-button ops-button-secondary" autofocus @click="$refs.confirmacion.close()">Conservar registro</button>
                    <button type="submit" class="ops-button ops-button-danger">Sí, eliminar</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
