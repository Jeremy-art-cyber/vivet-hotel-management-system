@extends('layouts.staff')
@section('title', $user->exists ? 'Edit user' : 'Add user')

@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card" style="max-width:760px">
  @csrf @if($user->exists) @method('PUT') @endif
  <div class="form-grid">
    <div class="field"><label for="name">Full name *</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div class="field"><label for="email">Email *</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}"></div>
    <div class="field"><label for="role">Role *</label>
      <select id="role" name="role">@foreach(\App\Models\User::ROLES as $k => $label)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $label }}</option>@endforeach</select></div>
    <div class="field"><label for="password">{{ $user->exists ? 'New password' : 'Password *' }}</label>
      <input id="password" type="password" name="password" autocomplete="new-password">
      <span class="hint">At least 8 characters with letters and numbers.{{ $user->exists ? ' Leave blank to keep the current password.' : '' }}</span></div>
    <div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
    <label class="check full"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Account is active</label>
  </div>
  <div class="btn-row mt">
    <button class="btn btn-primary">{{ $user->exists ? 'Save changes' : 'Create account' }}</button>
    <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancel</a>
  </div>
</form>
@endsection
