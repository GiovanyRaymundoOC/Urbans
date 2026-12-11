@if(session('status'))<div class="ops-notice" role="status">{{ session('status') }}</div>@endif
@if($errors->has('registro'))<div class="ops-alert" role="alert">{{ $errors->first('registro') }}</div>@endif
