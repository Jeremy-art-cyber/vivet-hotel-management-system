@extends('layouts.staff')
@php $editing = $reservation->exists; @endphp
@section('title', $editing ? 'Edit reservation '.$reservation->reference : 'New reservation')
@section('subtitle', 'Dates and room availability are validated before the booking is saved')

@section('content')
<form method="POST" action="{{ $editing ? route('staff.reservations.update', $reservation) : route('staff.reservations.store') }}" id="resForm" novalidate>
  @csrf @if($editing) @method('PUT') @endif

  <div class="grid g-main">
    <div>
      {{-- 1. Guest --}}
      <section class="card">
        <div class="card-head"><h2>1 · Guest</h2></div>
        @if($editing)
          <div class="picked"><span><strong>{{ $reservation->guest->full_name }}</strong> <span class="muted small">{{ $reservation->guest->phone }}</span></span></div>
        @else
          @php $mode = old('guest_mode', $selectedGuest ? 'existing' : 'existing'); @endphp
          <div class="seg mb">
            <label><input type="radio" name="guest_mode" value="existing" @checked($mode === 'existing')><span>Existing guest</span></label>
            <label><input type="radio" name="guest_mode" value="new" @checked($mode === 'new')><span>New guest</span></label>
          </div>
          <div data-mode="existing" @if($mode !== 'existing') hidden @endif>
            <input type="hidden" name="guest_id" id="guest_id" value="{{ old('guest_id', $selectedGuest?->id) }}">
            <div id="guestPicked" class="picked" @if(! $selectedGuest && ! old('guest_id')) hidden @endif>
              <span id="guestPickedName">{{ $selectedGuest?->full_name }}</span>
              <button type="button" class="link-btn" id="guestClear">Change</button>
            </div>
            <div id="guestSearchBox" @if($selectedGuest || old('guest_id')) hidden @endif>
              <input type="search" id="guestSearch" placeholder="Search by name, phone or email…" autocomplete="off" aria-label="Search guests">
              <div class="guest-result" id="guestResults" hidden></div>
            </div>
            @error('guest_id')<span class="err">{{ $message }}</span>@enderror
          </div>
          <div data-mode="new" class="form-grid" @if($mode !== 'new') hidden @endif>
            @include('staff.guests.fields', ['prefix' => 'guest.', 'g' => null])
          </div>
        @endif
      </section>

      {{-- 2. Stay --}}
      <section class="card">
        <div class="card-head"><h2>2 · Stay</h2></div>
        <div class="form-grid">
          <div class="field"><label for="check_in_date">Check-in date *</label>
            <input type="date" id="check_in_date" name="check_in_date" value="{{ old('check_in_date', $reservation->check_in_date?->toDateString() ?? $reservation->check_in_date) }}" @unless($editing) min="{{ today()->toDateString() }}" @endunless></div>
          <div class="field"><label for="check_out_date">Check-out date *</label>
            <input type="date" id="check_out_date" name="check_out_date" value="{{ old('check_out_date', $reservation->check_out_date?->toDateString() ?? $reservation->check_out_date) }}"></div>
          <div class="field"><label for="number_of_guests">Number of guests *</label>
            <input type="number" id="number_of_guests" name="number_of_guests" min="1" max="12" value="{{ old('number_of_guests', $reservation->number_of_guests) }}"></div>
          <div class="field"><label for="source">Booking channel *</label>
            <select id="source" name="source">
              @foreach(\App\Models\Reservation::SOURCES as $k => $label)
                <option value="{{ $k }}" @selected(old('source', $reservation->source) === $k)>{{ $label }}</option>
              @endforeach
            </select></div>
          <div class="field full"><label for="special_requests">Special requests</label>
            <textarea id="special_requests" name="special_requests" maxlength="1000">{{ old('special_requests', $reservation->special_requests) }}</textarea></div>
        </div>
      </section>

      {{-- 3. Room --}}
      <section class="card">
        <div class="card-head"><div><h2>3 · Room</h2><p id="roomMsg">Choose dates to see available rooms.</p></div></div>
        <div class="room-pick" id="roomPick" data-selected="{{ old('room_id', $reservation->room_id) }}"></div>
        @error('room_id')<span class="err">{{ $message }}</span>@enderror
      </section>
    </div>

    <aside>
      <div class="card" style="position:sticky;top:90px">
        <div class="card-head"><h2>Summary</h2></div>
        <div class="money">
          <div><span>Room</span><strong id="sumRoom">—</strong></div>
          <div><span>Nightly rate</span><span id="sumRate">—</span></div>
          <div><span>Nights</span><span id="sumNights">—</span></div>
          <div class="total"><span>Total</span><span id="sumTotal">—</span></div>
        </div>
        @unless($editing)
          <div class="field mt"><label>Status on save</label>
            <div class="seg">
              <label><input type="radio" name="status" value="confirmed" @checked(old('status', 'confirmed') === 'confirmed')><span>Confirmed</span></label>
              <label><input type="radio" name="status" value="pending" @checked(old('status') === 'pending')><span>Pending</span></label>
            </div></div>
        @endunless
        <button class="btn btn-primary mt" style="width:100%">{{ $editing ? 'Save changes' : 'Create reservation' }}</button>
        <a href="{{ $editing ? route('staff.reservations.show', $reservation) : route('staff.reservations.index') }}" class="btn btn-light mt" style="width:100%">Cancel</a>
      </div>
    </aside>
  </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const { $, $$ } = window.Vivet;
  const kes = (n) => 'KES ' + Number(n).toLocaleString();
  const ignore = @json($editing ? $reservation->id : null);
  const pick = $('#roomPick'), msg = $('#roomMsg');
  const inEl = $('#check_in_date'), outEl = $('#check_out_date'), gEl = $('#number_of_guests');
  let rooms = [], nights = 0, timer;

  // Guest mode switch
  $$('input[name=guest_mode]').forEach((r) => r.addEventListener('change', () => {
    $$('[data-mode]').forEach((b) => b.hidden = b.dataset.mode !== r.value);
  }));

  // Guest search
  const search = $('#guestSearch');
  if (search) {
    const results = $('#guestResults');
    search.addEventListener('input', () => {
      clearTimeout(timer);
      const q = search.value.trim();
      if (q.length < 2) { results.hidden = true; return; }
      timer = setTimeout(async () => {
        const res = await fetch(@json(route('staff.guests.index')) + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
        const data = await res.json();
        results.innerHTML = data.data.length ? '' : '<p class="empty small">No match — switch to “New guest”.</p>';
        data.data.forEach((g) => {
          const b = document.createElement('button'); b.type = 'button';
          b.innerHTML = `<strong></strong> <span class="muted small"></span>`;
          b.querySelector('strong').textContent = g.name;
          b.querySelector('span').textContent = [g.phone, g.email].filter(Boolean).join(' · ');
          b.addEventListener('click', () => {
            $('#guest_id').value = g.id; $('#guestPickedName').textContent = g.name;
            $('#guestPicked').hidden = false; $('#guestSearchBox').hidden = true; results.hidden = true;
          });
          results.appendChild(b);
        });
        results.hidden = false;
      }, 220);
    });
    $('#guestClear').addEventListener('click', () => {
      $('#guest_id').value = ''; $('#guestPicked').hidden = true; $('#guestSearchBox').hidden = false; search.focus();
    });
  }

  function summary() {
    const sel = pick.querySelector('input:checked');
    const room = sel && rooms.find((r) => String(r.id) === sel.value);
    $('#sumRoom').textContent = room ? `${room.number} · ${room.type}` : '—';
    $('#sumRate').textContent = room ? kes(room.rate) : '—';
    $('#sumNights').textContent = nights || '—';
    $('#sumTotal').textContent = room ? kes(room.total) : '—';
  }

  async function load() {
    if (!inEl.value || !outEl.value) return;
    if (outEl.value <= inEl.value) { msg.textContent = 'Check-out must be after check-in.'; msg.style.color = 'var(--red)'; pick.innerHTML = ''; summary(); return; }
    msg.textContent = 'Checking availability…'; msg.style.color = '';
    const p = new URLSearchParams({ check_in: inEl.value, check_out: outEl.value, guests: gEl.value || 1 });
    if (ignore) p.set('ignore', ignore);
    const res = await fetch(@json(route('staff.availability.rooms')) + '?' + p, { headers: { Accept: 'application/json' } });
    const data = await res.json();
    if (!res.ok) { msg.textContent = (data.errors || ['Invalid dates'])[0]; msg.style.color = 'var(--red)'; pick.innerHTML = ''; rooms = []; summary(); return; }
    rooms = data.rooms; nights = data.nights;
    const keep = pick.querySelector('input:checked')?.value || pick.dataset.selected;
    msg.textContent = rooms.length ? `${rooms.length} room(s) free for ${nights} night(s).` : 'No rooms are free for these dates and party size.';
    msg.style.color = rooms.length ? 'var(--green)' : 'var(--red)';
    pick.innerHTML = '';
    rooms.forEach((r) => {
      const l = document.createElement('label');
      l.innerHTML = `<input type="radio" name="room_id" value="${r.id}"><span class="rp"><strong>${r.number}</strong><small></small><small></small></span>`;
      l.querySelectorAll('small')[0].textContent = `${r.type} · up to ${r.max}`;
      l.querySelectorAll('small')[1].textContent = `${kes(r.rate)} / night` + (r.status !== 'available' ? ` · now ${r.status}` : '');
      const i = l.querySelector('input'); if (String(r.id) === String(keep)) i.checked = true;
      i.addEventListener('change', summary);
      pick.appendChild(l);
    });
    summary();
  }

  [inEl, outEl, gEl].forEach((el) => el.addEventListener('change', load));
  inEl.addEventListener('change', () => { if (inEl.value) outEl.min = inEl.value; });
  load();
});
</script>
@endpush
