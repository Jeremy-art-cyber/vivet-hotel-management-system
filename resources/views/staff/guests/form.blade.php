@extends('layouts.staff')
@section('title', $guest->exists ? 'Edit guest' : 'Register guest')

@section('content')
<form method="POST" action="{{ $guest->exists ? route('staff.guests.update', $guest) : route('staff.guests.store') }}" class="card" style="max-width:860px">
  @csrf @if($guest->exists) @method('PUT') @endif
  <div class="form-grid">
    @include('staff.guests.fields', ['prefix' => '', 'g' => $guest])
  </div>
  <p class="small muted mt">Collect only what is needed for the stay. Records are handled in line with the Kenya Data Protection Act, 2019.</p>
  <div class="btn-row mt">
    <button class="btn btn-primary">{{ $guest->exists ? 'Save changes' : 'Register guest' }}</button>
    <a href="{{ $guest->exists ? route('staff.guests.show', $guest) : route('staff.guests.index') }}" class="btn btn-light">Cancel</a>
  </div>
</form>
@endsection
