<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public function mount(): void { Gate::authorize('viewAny', User::class); }

    #[On('preparar-edicion-usuario')]
    public function prepararEdicion(int $id): void
    {
        $usuario = User::findOrFail($id);
        Gate::authorize('update', $usuario);
        $this->redirectRoute('usuario.edit', $usuario);
    }

    #[On('preparar-eliminacion-usuario')]
    public function prepararEliminacion(int $id): void
    {
        $usuario = User::findOrFail($id);
        Gate::authorize('delete', $usuario);
        $this->redirectRoute('usuario.show', $usuario);
    }
}; ?>
<div></div>
