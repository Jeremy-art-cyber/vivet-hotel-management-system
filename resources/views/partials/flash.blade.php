@if(session('success'))
  <div class="alert alert-success" role="status" data-dismiss>{{ session('success') }}<button type="button" aria-label="Dismiss">×</button></div>
@endif
@if(session('error'))
  <div class="alert alert-error" role="alert" data-dismiss>{{ session('error') }}<button type="button" aria-label="Dismiss">×</button></div>
@endif
@if(session('status'))
  <div class="alert alert-info" role="status">{{ session('status') }}</div>
@endif
@if($errors->any())
  <div class="alert alert-error" role="alert">
    <strong>Please check the following:</strong>
    <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif
