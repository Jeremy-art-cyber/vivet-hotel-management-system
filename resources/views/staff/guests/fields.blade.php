@php
  $n = fn ($f) => $prefix ? "guest[$f]" : $f;
  $o = fn ($f) => old($prefix ? "guest.$f" : $f, $g->$f ?? null);
  $e = fn ($f) => $errors->first($prefix ? "guest.$f" : $f);
@endphp
<div class="field"><label for="{{ $prefix }}first_name">First name *</label>
  <input id="{{ $prefix }}first_name" name="{{ $n('first_name') }}" value="{{ $o('first_name') }}" maxlength="80" @class(['is-invalid' => $e('first_name')])>
  @if($e('first_name'))<span class="err">{{ $e('first_name') }}</span>@endif</div>
<div class="field"><label for="{{ $prefix }}last_name">Last name *</label>
  <input id="{{ $prefix }}last_name" name="{{ $n('last_name') }}" value="{{ $o('last_name') }}" maxlength="80" @class(['is-invalid' => $e('last_name')])>
  @if($e('last_name'))<span class="err">{{ $e('last_name') }}</span>@endif</div>
<div class="field"><label for="{{ $prefix }}phone">Phone *</label>
  <input id="{{ $prefix }}phone" type="tel" name="{{ $n('phone') }}" value="{{ $o('phone') }}" placeholder="+254 7XX XXX XXX" @class(['is-invalid' => $e('phone')])>
  @if($e('phone'))<span class="err">{{ $e('phone') }}</span>@endif</div>
<div class="field"><label for="{{ $prefix }}email">Email</label>
  <input id="{{ $prefix }}email" type="email" name="{{ $n('email') }}" value="{{ $o('email') }}" @class(['is-invalid' => $e('email')])>
  @if($e('email'))<span class="err">{{ $e('email') }}</span>@endif</div>
<div class="field"><label for="{{ $prefix }}id_number">National ID / Passport no.</label>
  <input id="{{ $prefix }}id_number" name="{{ $n('id_number') }}" value="{{ $o('id_number') }}" maxlength="40">
  <span class="hint">Can be recorded at check-in.</span></div>
<div class="field"><label for="{{ $prefix }}nationality">Nationality</label>
  <input id="{{ $prefix }}nationality" name="{{ $n('nationality') }}" value="{{ $o('nationality') }}" maxlength="60"></div>
@if(! $prefix)
<div class="field full"><label for="address">Address</label>
  <input id="address" name="address" value="{{ $o('address') }}" maxlength="255"></div>
<div class="field full"><label for="notes">Notes</label>
  <textarea id="notes" name="notes" maxlength="2000">{{ $o('notes') }}</textarea></div>
@endif
