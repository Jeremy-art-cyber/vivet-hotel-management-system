@extends('layouts.staff')
@section('title', 'Room Status')
@section('subtitle', 'Live housekeeping board — update a room as it is cleaned or serviced')

@section('content')
<div class="card mb">
  <div class="btn-row" style="justify-content:space-between">
    <div class="legend-row">
      <span style="--c:#5b8f58">Available</span><span style="--c:var(--blue)">Occupied</span>
      <span style="--c:#d3a43c">Cleaning</span><span style="--c:var(--red)">Maintenance</span>
    </div>
    <form method="GET"><select name="type" data-autosubmit aria-label="Filter by room type">
      <option value="">All room types</option>
      @foreach($types as $t)<option value="{{ $t->id }}" @selected($type == $t->id)>{{ $t->name }}</option>@endforeach
    </select></form>
  </div>
</div>

@foreach($floors as $floor => $rooms)
  <h2 class="floor-title">Floor {{ $floor }}</h2>
  <div class="room-tiles">
    @foreach($rooms as $room)
      @php $cur = $current[$room->id] ?? null; $nx = $next[$room->id] ?? null; @endphp
      <div class="tile {{ $room->status }}" id="room-{{ $room->id }}">
        <div style="display:flex;justify-content:space-between;align-items:start">
          <div><div class="no">{{ $room->room_number }}</div><div class="type">{{ $room->roomType->name }}</div></div>
          <span class="badge badge-{{ $room->status }}" data-label>{{ $room->statusLabel() }}</span>
        </div>
        <div class="who">
          @if($cur)
            <a href="{{ route('staff.reservations.show', $cur) }}">{{ $cur->guest->full_name }}</a><br><span class="muted">until {{ $cur->check_out_date->format('D j M') }}</span>
          @elseif($nx)
            <span class="muted">Next:</span> {{ $nx->guest->full_name }}<br><span class="muted">{{ $nx->check_in_date->isToday() ? 'arriving today' : $nx->check_in_date->format('D j M') }}</span>
          @else
            <span class="muted">No upcoming arrivals</span>
          @endif
        </div>
        @if(! $cur)
          <form method="POST" action="{{ route('staff.rooms.status', $room) }}" data-room-status>
            @csrf @method('PATCH')
            <select name="status" aria-label="Set status for room {{ $room->room_number }}">
              @foreach(['available', 'cleaning', 'maintenance'] as $s)
                <option value="{{ $s }}" @selected($room->status === $s)>{{ \App\Models\Room::STATUSES[$s] }}</option>
              @endforeach
            </select>
          </form>
        @endif
        @if($room->notes)<p class="small muted" style="margin:8px 0 0">{{ $room->notes }}</p>@endif
      </div>
    @endforeach
  </div>
@endforeach
@endsection

@push('scripts')
<script>
  // Update a room's status in place without reloading the board.
  document.querySelectorAll('[data-room-status] select').forEach((sel) => {
    sel.addEventListener('change', async () => {
      const form = sel.form, tile = form.closest('.tile');
      const res = await fetch(form.action, {
        method: 'POST', body: new FormData(form),
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) { form.submit(); return; }
      const data = await res.json();
      tile.className = 'tile ' + data.status;
      const b = tile.querySelector('[data-label]'); b.className = 'badge badge-' + data.status; b.textContent = data.label;
      tile.animate([{ transform: 'scale(.97)' }, { transform: 'scale(1)' }], { duration: 220 });
    });
  });
</script>
@endpush
