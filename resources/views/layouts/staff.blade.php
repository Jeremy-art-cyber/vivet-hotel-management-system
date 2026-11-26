<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex">
  <title>@yield('title', 'Dashboard') · Vivet Hotel Management</title>
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('css/staff.css') }}?v=1">
  @stack('head')
</head>
<body class="staff">
  <a href="#main" class="skip-link">Skip to content</a>
  <aside class="sidebar" id="sidebar">
    <a href="{{ route('staff.dashboard') }}" class="side-brand">
      <span class="side-mark">V</span>
      <span><strong>VIVET</strong><small>Hotel Management</small></span>
    </a>

    @php $r = request()->route()?->getName() ?? ''; @endphp
    <nav class="side-nav" aria-label="Main">
      <p class="side-label">Operations</p>
      <a href="{{ route('staff.dashboard') }}" @class(['active' => $r === 'staff.dashboard'])><span>◈</span> Dashboard</a>
      <a href="{{ route('staff.front-desk') }}" @class(['active' => $r === 'staff.front-desk'])><span>⇋</span> Check-in / Check-out</a>
      <a href="{{ route('staff.reservations.index') }}" @class(['active' => str_starts_with($r, 'staff.reservations')])>
        <span>▤</span> Reservations @if($pendingCount)<em class="count">{{ $pendingCount }}</em>@endif
      </a>
      <a href="{{ route('staff.availability') }}" @class(['active' => $r === 'staff.availability'])><span>▦</span> Availability</a>
      <a href="{{ route('staff.guests.index') }}" @class(['active' => str_starts_with($r, 'staff.guests')])><span>☺</span> Guests</a>
      <a href="{{ route('staff.rooms') }}" @class(['active' => $r === 'staff.rooms'])><span>▣</span> Room Status</a>
      <a href="{{ route('staff.payments.index') }}" @class(['active' => str_starts_with($r, 'staff.payments')])><span>◎</span> Payments</a>

      @if(auth()->user()->isAdmin())
        <p class="side-label">Administration</p>
        <a href="{{ route('admin.reports') }}" @class(['active' => str_starts_with($r, 'admin.reports')])><span>▲</span> Reports</a>
        <a href="{{ route('admin.room-types.index') }}" @class(['active' => str_starts_with($r, 'admin.room-types')])><span>❖</span> Room Types</a>
        <a href="{{ route('admin.rooms.index') }}" @class(['active' => str_starts_with($r, 'admin.rooms')])><span>#</span> Rooms</a>
        <a href="{{ route('admin.users.index') }}" @class(['active' => str_starts_with($r, 'admin.users')])><span>⚿</span> Users &amp; Roles</a>
      @endif
    </nav>

    <div class="side-foot">
      <a href="{{ route('home') }}" target="_blank" rel="noopener">View guest website ↗</a>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="top">
      <button class="menu-btn" type="button" aria-controls="sidebar" aria-expanded="false" data-menu>☰<span class="sr-only">Menu</span></button>
      <div class="top-title">
        <h1>@yield('title', 'Dashboard')</h1>
        @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
      </div>
      <div class="top-actions">@yield('actions')</div>
      <div class="user-chip">
        <span class="avatar">{{ auth()->user()->initials() }}</span>
        <span class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roleLabel() }}</small></span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="link-btn">Sign out</button></form>
      </div>
    </header>

    <main id="main" class="content">
      @include('partials.flash')
      @yield('content')
    </main>
  </div>

  <script src="{{ asset('js/staff.js') }}?v=1" defer></script>
  @stack('scripts')
</body>
</html>
