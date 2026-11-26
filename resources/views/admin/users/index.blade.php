@extends('layouts.staff')
@section('title', 'Users & Roles')
@section('subtitle', 'Manage who can sign in and what they can access')
@section('actions')<a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Add user</a>@endsection

@section('content')
<div class="grid g-main">
  <div class="card">
    <div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
      <tbody>
      @foreach($users as $u)
        <tr>
          <td><strong>{{ $u->name }}</strong> @if($u->is(auth()->user()))<span class="t-sub">You</span>@endif</td>
          <td>{{ $u->email }}</td>
          <td>{!! status_badge($u->role, $u->roleLabel()) !!}</td>
          <td>{!! $u->is_active ? status_badge('active', 'Active') : status_badge('inactive', 'Deactivated') !!}</td>
          <td class="small">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
          <td class="right"><a href="{{ route('admin.users.edit', $u) }}" class="btn btn-light btn-sm">Edit</a></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </div>
  <aside class="card">
    <div class="card-head"><h2>Role permissions</h2></div>
    <p class="small"><strong>Administrator</strong> — everything staff can do, plus user accounts and roles, room and room-type records, and operational reports.</p>
    <p class="small"><strong>Hotel staff</strong> — register and retrieve guests, create and update reservations, check availability, check guests in and out, record payments and print bills.</p>
    <p class="small muted">Deactivated users are signed out immediately and cannot sign in.</p>
  </aside>
</div>
@endsection
