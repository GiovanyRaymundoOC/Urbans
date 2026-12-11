<?php

use App\Models\{User, Pais, Estado, CodigoPostal, Colonia, Calle, Sucursal};
use App\Services\GuardarUsuario;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\{Computed, Locked};
use Livewire\Component;

new class extends Component {
    #[Locked] public ?int $usuarioId = null;
    public $name = '', $apellido_paterno = '', $apellido_materno = '', $email = '', $id_sucursal = '', $roles = '';
    public $password = '', $password_confirmation = '';
    public bool $usar_direccion = true;
    public $pais = '', $estado = '', $codigoPostal = '', $colonia = '', $calle = '';
    public $codigo_nuevo = '', $colonia_nueva = '', $calle_nueva = '', $numero_exterior = '', $numero_interior = '';

    public function mount(?int $usuarioId = null): void
    {
        $this->usuarioId = $usuarioId;
        $usuario = $usuarioId ? User::with(['roles', 'direccion.calle.colonia.codigoPostal.estado.pais'])->findOrFail($usuarioId) : null;
        Gate::authorize($usuario ? 'update' : 'create', $usuario ?? User::class);
        $mexico = Pais::whereIn('nombre', ['México', 'Mexico'])->first();
        $this->pais = $mexico?->getKey() ?? '';
        $this->estado = $mexico ? Estado::where('id_pais', $mexico->getKey())->where('nombre', 'Oaxaca')->value('id_estado') ?? '' : '';
        if ($usuario) {
            foreach (['name','apellido_paterno','apellido_materno','email','id_sucursal'] as $field) $this->$field = $usuario->$field ?? '';
            $this->roles = $usuario->roles->first()?->name ?? '';
            $direccion = $usuario->direccion;
            $this->usar_direccion = $direccion !== null;
            if ($direccion) {
                $calle = $direccion->calle;
                $colonia = $calle?->colonia;
                $cp = $colonia?->codigoPostal;
                $this->calle = $calle?->getKey() ?? '';
                $this->colonia = $colonia?->getKey() ?? '';
                $this->codigoPostal = $cp?->getKey() ?? '';
                $this->estado = $cp?->estado?->getKey() ?? '';
                $this->pais = $cp?->estado?->pais?->getKey() ?? '';
                $this->numero_exterior = $direccion->numero_exterior;
                $this->numero_interior = $direccion->numero_interior ?? '';
            }
        }
    }

    #[Computed] public function paises() { return Pais::orderBy('nombre')->get(); }
    #[Computed] public function estados() { return Estado::where('id_pais', $this->pais ?: 0)->orderBy('nombre')->get(); }
    #[Computed] public function codigos() { return CodigoPostal::where('id_estado', $this->estado ?: 0)->orderBy('numero')->get(); }
    #[Computed] public function colonias() { return Colonia::where('id_cp', is_numeric($this->codigoPostal) ? $this->codigoPostal : 0)->orderBy('nombre')->get(); }
    #[Computed] public function calles() { return Calle::where('id_colonia', is_numeric($this->colonia) ? $this->colonia : 0)->orderBy('nombre')->get(); }
    #[Computed] public function sucursales() { return Sucursal::orderBy('nombre')->get(); }

    public function updated($property): void
    {
        $dependencias = ['pais' => ['estado','codigoPostal','colonia','calle'], 'estado' => ['codigoPostal','colonia','calle'], 'codigoPostal' => ['colonia','calle'], 'colonia' => ['calle']];
        if (isset($dependencias[$property])) {
            $this->reset(...$dependencias[$property]);
            $this->reset('colonia_nueva','calle_nueva');
            if ($property !== 'colonia') $this->reset('codigo_nuevo');
            $this->resetErrorBag();
            if ($property === 'pais') $this->estado = Estado::where('id_pais', $this->pais ?: 0)->where('nombre', 'Oaxaca')->value('id_estado') ?? '';
        }
    }

    public function save(): void
    {
        $datos = $this->all();
        $usuario = app(GuardarUsuario::class)->guardar($datos, $this->usuarioId ? User::findOrFail($this->usuarioId) : null);
        $this->reset('password', 'password_confirmation');
        session()->flash('status', 'Usuario y rol guardados correctamente.');
        $this->redirectRoute('usuario.show', $usuario);
    }
}; ?>
<form wire:submit="save" class="ops-panel ops-form-panel">
@if($errors->any())<div class="ops-alert" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="ops-section-title"><span>01</span><div><h2>Datos de la cuenta</h2><p>El rol determina las secciones y acciones disponibles.</p></div></div>
<div class="ops-form-grid">@foreach(['name' => 'Nombre(s)', 'apellido_paterno' => 'Apellido paterno', 'apellido_materno' => 'Apellido materno (opcional)', 'email' => 'Correo electrónico'] as $field => $label)<div class="ops-field"><label for="user-{{ $field }}">{{ $label }}</label><input id="user-{{ $field }}" wire:model="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" maxlength="100" @required($field !== 'apellido_materno')></div>@endforeach
<div class="ops-field"><label for="user-sucursal">Sucursal *</label><select id="user-sucursal" wire:model="id_sucursal" required><option value="">Selecciona una sucursal</option>@foreach($this->sucursales as $sucursal)<option value="{{ $sucursal->getKey() }}">{{ $sucursal->nombre }}</option>@endforeach</select></div>
<div class="ops-field"><label for="user-rol">Rol *</label><select id="user-rol" wire:model.live="roles" required><option value="">Selecciona un rol</option>@foreach(GuardarUsuario::ROLES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><p>{{ match($roles) { 'admin' => 'Control completo, usuarios y roles.', 'gerente' => 'Operación, catálogos y reportes; sin administrar usuarios.', 'cajero' => 'Venta de boletos, paquetería y consultas operativas.', 'chofer' => 'Consulta de su propia corrida y perfil.', default => 'Selecciona el nivel de acceso.' } }}</p></div>
@foreach(['password' => $usuarioId ? 'Nueva contraseña (opcional)' : 'Contraseña *', 'password_confirmation' => 'Confirmar contraseña'] as $field => $label)<div class="ops-field"><label for="user-{{ $field }}">{{ $label }}</label><input id="user-{{ $field }}" type="password" wire:model="{{ $field }}" autocomplete="new-password" minlength="8" @required(!$usuarioId)></div>@endforeach</div>
<div class="ops-section-title" style="margin-top:32px"><span>02</span><div><h2>Domicilio</h2><label><input type="checkbox" wire:model.live="usar_direccion"> Registrar domicilio</label></div></div>
@if($usar_direccion)<div class="ops-form-grid">
@foreach(['pais' => ['País', $this->paises, 'nombre', false], 'estado' => ['Estado', $this->estados, 'nombre', !$pais], 'codigoPostal' => ['Código postal', $this->codigos, 'numero', !$estado], 'colonia' => ['Colonia', $this->colonias, 'nombre', !$codigoPostal], 'calle' => ['Calle', $this->calles, 'nombre', !$colonia]] as $field => [$label, $items, $column, $disabled])<div class="ops-field"><label for="user-{{ $field }}">{{ $label }} *</label><select id="user-{{ $field }}" wire:model.live="{{ $field }}" @disabled($disabled) required><option value="">Selecciona {{ mb_strtolower($label) }}</option>@foreach($items as $item)<option value="{{ $item->getKey() }}">{{ $item->$column }}</option>@endforeach @if($field === 'codigoPostal')<option value="nuevo">No aparece: registrar otro código postal</option>@endif @if(in_array($field, ['colonia','calle']))<option value="nueva">No aparece: registrar otra {{ $field }}</option>@endif</select></div>
@if($field === 'codigoPostal' && $codigoPostal === 'nuevo')<div class="ops-field"><label for="codigo-nuevo">Código postal del domicilio (5 dígitos) *</label><input id="codigo-nuevo" wire:model="codigo_nuevo" pattern="[0-9]{5}" maxlength="5" inputmode="numeric" required></div>@endif
@if($field === 'colonia' && $colonia === 'nueva')<div class="ops-field"><label for="colonia-nueva">Nombre de la colonia *</label><input id="colonia-nueva" wire:model="colonia_nueva" maxlength="125" required></div>@endif
@if($field === 'calle' && $calle === 'nueva')<div class="ops-field"><label for="calle-nueva">Nombre de la calle *</label><input id="calle-nueva" wire:model="calle_nueva" maxlength="125" required></div>@endif
@endforeach
<div class="ops-field"><label for="user-exterior">Número exterior *</label><input id="user-exterior" wire:model="numero_exterior" maxlength="30" placeholder="Ej. 15A o S/N" required></div><div class="ops-field"><label for="user-interior">Número interior (opcional)</label><input id="user-interior" wire:model="numero_interior" maxlength="30"></div>
</div>@endif
<div class="ops-form-footer"><a class="ops-button ops-button-secondary" href="{{ route('usuario.index') }}">Cancelar</a><button class="ops-button" wire:loading.attr="disabled"><span wire:loading.remove wire:target="save">Guardar usuario y rol</span><span wire:loading wire:target="save">Guardando…</span></button></div>
</form>
