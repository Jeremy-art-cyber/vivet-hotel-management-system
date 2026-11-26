@extends('layouts.staff')
@section('title', 'Check-in & Check-out')
@section('subtitle', 'Arrivals, in-house guests and departures')

@section('content')
<div class="grid g-2">
  <section class="card">
    <div class="card-head"><div><h2>Arrivals</h2><p>Confirmed reservations due today or overdue</p></div><span class="badge badge-confirmed">{{ $arrivals->count() }}</span></div>
    <div class="lane">
      @forelse($arrivals as $r)
        <div class="lane-item">
          <div class="room-no">{{ $r->room->room_number }}</div>
          <div>
            <a href="{{ route('staff.reservations.show', $r) }}" style="color:var(--ink);font-weight:600;text-decoration:none">{{ $r->guest->full_name }}</a>
            <span class="t-sub">{{ $r->room->roomType->name }} · {{ $r->number_of_guests }} guest(s) · until {{ $r->check_out_date->format('D j M') }}</span>
            @if($r->check_in_date->lt(today()))<span class="t-sub late">Expected {{ $r->check_in_date->format('D j M') }}</span>@endif
            @if($r->room->status !== 'available')<span class="t-sub" style="color:var(--amber)">Room is currently: {{ $r->room->statusLabel() }}</span>@endif
          </div>
          <form method="POST" action="{{ route('staff.reservations.check-in', $r) }}" class="btn-row">
            @csrf
            <input type="text" name="id_number" placeholder="ID / passport no." value="{{ $r->guest->id_number }}" style="width:150px;padding:7px 9px;font-size:.8rem" aria-label="Guest ID or passport number">
            <button class="btn btn-success btn-sm">Check in</button>
          </form>
        </div>
      @empty
        <p class="empty">No guests waiting to check in.</p>
      @endforelse
    </div>

    @if($upcoming->isNotEmpty())
      <h3 class="floor-title">Next 3 days</h3>
      <div class="table-wrap"><table><tbody>
        @foreach($upcoming as $r)
          <tr><td><a class="row-link" href="{{ route('staff.reservations.show', $r) }}">{{ $r->guest->full_name }}</a><span class="t-sub">Room {{ $r->room->room_number }}</span></td>
          <td class="right small">{{ $r->check_in_date->format('D j M') }}</td></tr>
        @endforeach
      </tbody></table></div>
    @endif
  </section>

  <section class="card">
    <div class="card-head"><div><h2>In house</h2><p>Checked-in guests — departures due first</p></div><span class="badge badge-checked_in">{{ $inHouse->count() }}</span></div>
    <div class="lane">
      @forelse($inHouse as $r)
        @php $bal = $r->balance(); $due = $r->check_out_date->lte(today()); @endphp
        <div class="lane-item">
          <div class="room-no">{{ $r->room->room_number }}</div>
          <div>
            <a href="{{ route('staff.reservations.show', $r) }}" style="color:var(--ink);font-weight:600;text-decoration:none">{{ $r->guest->full_name }}</a>
            <span class="t-sub">Departs {{ $r->check_out_date->format('D j M') }} @if($due)<span class="late">· due now</span>@endif</span>
            <span class="t-sub">Balance: <strong style="color:{{ $bal > 0 ? 'var(--red)' : 'var(--green)' }}">{{ kes($bal) }}</strong></span>
          </div>
          <div class="btn-row">
            @if($bal > 0)<a href="{{ route('staff.payments.create', $r) }}" class="btn btn-light btn-sm">Take payment</a>@endif
            <form method="POST" action="{{ route('staff.reservations.check-out', $r) }}" @if($bal > 0) data-confirm="This guest still owes {{ kes($bal) }}. Check out anyway?" @endif>
              @csrf
              @if($bal > 0)<input type="hidden" name="acknowledge_balance" value="1">@endif
              <button class="btn btn-dark btn-sm">Check out</button>
            </form>
          </div>
        </div>
      @empty
        <p class="empty">No guests are checked in.</p>
      @endforelse
    </div>
  </section>
</div>
@endsection
