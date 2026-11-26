<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Staff sign in · Vivet Hotel</title>
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('css/staff.css') }}?v=1">
</head>
<body>
  <div class="auth-page">
    <div class="auth-art" style="background-image:url('{{ site_image('space-reception', null, 1400) }}')">
      <div class="side-mark" style="width:54px;height:54px;font-size:1.8rem;color:#f4e4bd">V</div>
      <h2 style="margin-top:18px">Vivet Hotel Management System</h2>
      <p>Guests, rooms, reservations, check-in and check-out, payments and reports — in one place.</p>
    </div>
    <div class="auth-box">
      <div class="auth-card">
        <a href="{{ route('home') }}" class="small">← Back to the guest website</a>
        <h1>Staff sign in</h1>
        <p class="muted small">Authorised hotel staff and administrators only.</p>
        @include('partials.flash')
        <form method="POST" action="{{ url('/login') }}" novalidate>
          @csrf
          <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus @class(['is-invalid' => $errors->has('email')])>
          </div>
          <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
          </div>
          <label class="check mt"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
          <button class="btn btn-primary mt" type="submit" style="width:100%;padding:12px">Sign in</button>
        </form>
        @if(app()->environment('local'))
          <div class="alert alert-info mt small">
            <strong>Demo accounts (local only)</strong><br>
            Admin: admin@vivethotel.test / Admin@2026<br>
            Staff: reception@vivethotel.test / Staff@2026
          </div>
        @endif
      </div>
    </div>
  </div>
</body>
</html>
