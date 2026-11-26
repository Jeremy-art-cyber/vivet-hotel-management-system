@extends('layouts.staff')
@section('title', 'Dashboard')
@section('subtitle', now()->format('l, j F Y'))
@section('actions')
  <a href="{{ route('staff.reservations.create') }}" class="btn btn-primary">+ New reservation</a>
@endsection

@section('content')
<div class="grid g-4">
  <div class="card stat accent">
    <div class="label">Occupancy tonight</div>
    <div class="value"><span data-count="{{ $stats['occupancy'] }}" data-suffix="%">{{ $stats['occupancy'] }}%</span></div>
    <div class="note">{{ $stats['in_house'] }} of {{ $stats['total_rooms'] }} rooms in house</div>
  </div>
  <div class="card stat">
    <div class="label">Pending requests</div>
    <div class="value"><span data-count="{{ $stats['pending'] }}">{{ $stats['pending'] }}</span></div>
    <div class="note"><a href="{{ route('staff.reservations.index', ['status' => 'pending']) }}">Review requests →</a></div>
  </div>
  <div class="card stat">
    <div class="label">Collected today</div>
    <div class="value">{{ kes($stats['revenue_today']) }}</div>
    <div class="note">{{ kes($stats['revenue_month']) }} this month</div>
  </div>
  <div class="card stat">
    <div class="label">Outstanding balances</div>
    <div class="value" style="color:var(--red)">{{ kes($stats['outstanding']) }}</div>
    <div class="note"><a href="{{ route('staff.payments.index') }}">Payments →</a></div>
  </div>
</div>

<div class="grid g-main mt">
  <div class="card">
    <div class="card-head">
      <div><h2>14-day occupancy forecast</h2><p>Rooms held by pending, confirmed and checked-in reservations</p></div>
      <a href="{{ route('staff.availability') }}" class="btn btn-light btn-sm">Open calendar</a>
    </div>
    <div class="bars">
      @foreach($forecast as $f)
        <div class="bar">
          <i style="height:{{ max(2, $f['rate']) }}%; animation-delay: {{ $loop->index * 35 }}ms" data-tip="{{ $f['booked'] }} rooms · {{ $f['rate'] }}%"></i>
          <span>{{ $f['date'] }}</span>
        </div>
      @endforeach
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Room status</h2><a href="{{ route('staff.rooms') }}" class="btn btn-light btn-sm">Room board</a></div>
    @php
      $colors = ['available' => '#5b8f58', 'occupied' => '#3c6681', 'cleaning' => '#d3a43c', 'maintenance' => '#a84b43'];
      $total = max(1, $roomStatus->sum()); $acc = 0;
    @endphp
    <div class="donut-wrap">
      <svg viewBox="0 0 42 42" width="150" height="150" role="img" aria-label="Room status breakdown">
        <circle cx="21" cy="21" r="15.9" fill="none" stroke="#ecebe6" stroke-width="5"/>
        @foreach($colors as $s => $c)
          @php $pct = ($roomStatus[$s] ?? 0) / $total * 100; @endphp
          @if($pct > 0)
            <circle cx="21" cy="21" r="15.9" fill="none" stroke="{{ $c }}" stroke-width="5"
              stroke-dasharray="{{ $pct }} {{ 100 - $pct }}" stroke-dashoffset="{{ 25 - $acc }}"/>
          @endif
          @php $acc += $pct; @endphp
        @endforeach
        <text x="21" y="20" text-anchor="middle" font-family="Georgia" font-size="7" fill="#26332c">{{ $roomStatus->sum() }}</text>
        <text x="21" y="26" text-anchor="middle" font-size="3" fill="#69756b">ROOMS</text>
      </svg>
      <ul class="legend">
        @foreach($colors as $s => $c)
          <li><i style="background:{{ $c }}"></i> {{ \App\Models\Room::STATUSES[$s] }} <strong style="margin-left:auto;padding-left:14px">{{ $roomStatus[$s] ?? 0 }}</strong></li>
        @endforeach
      </ul>
    </div>
  </div>
</div>

<div class="grid g-2 mt">
  <div class="card">
    <div class="card-head"><h2>Arrivals due</h2><a href="{{ route('staff.front-desk') }}" class="small">Front desk →</a></div>
    @forelse($arrivals as $r)
      <div class="lane-item" style="margin-bottom:8px">
        <div class="room-no">{{ $r->room->room_number }}</div>
        <div><a class="row-link" href="{{ route('staff.reservations.show', $r) }}" style="color:var(--ink);font-weight:600;text-decoration:none">{{ $r->guest->full_name }}</a>
          <span class="t-sub">{{ $r->room->roomType->name }} · {{ $r->nights() }} night(s) @if($r->check_in_date->lt(today()))<span class="late">· due {{ $r->check_in_date->format('j M') }}</span>@endif</span></div>
        <form method="POST" action="{{ route('staff.reservations.check-in', $r) }}">@csrf<button class="btn btn-success btn-sm">Check in</button></form>
      </div>
    @empty
      <p class="empty">No arrivals waiting.</p>
    @endforelse
  </div>
  <div class="card">
    <div class="card-head"><h2>Departures due</h2><a href="{{ route('staff.front-desk') }}" class="small">Front desk →</a></div>
    @forelse($departures as $r)
      <div class="lane-item" style="margin-bottom:8px">
        <div class="room-no">{{ $r->room->room_number }}</div>
        <div><strong>{{ $r->guest->full_name }}</strong>
          <span class="t-sub">Balance: <span @class(['due' => $r->balance() > 0])>{{ kes($r->balance()) }}</span></span></div>
        <a class="btn btn-light btn-sm" href="{{ route('staff.reservations.show', $r) }}">Open</a>
      </div>
    @empty
      <p class="empty">No departures due today.</p>
    @endforelse
  </div>
</div>

<div class="grid g-2 mt">
  <div class="card">
    <div class="card-head"><h2>Latest website requests</h2><a href="{{ route('staff.reservations.index', ['status' => 'pending']) }}" class="small">All pending →</a></div>
    <div class="table-wrap"><table>
      <tbody>
      @forelse($pending as $r)
        <tr>
          <td><a class="row-link" href="{{ route('staff.reservations.show', $r) }}">{{ $r->guest->full_name }}</a><span class="t-sub mono">{{ $r->reference }}</span></td>
          <td class="small">{{ $r->check_in_date->format('j M') }} – {{ $r->check_out_date->format('j M') }}<span class="t-sub">{{ $r->room->roomType->name }}</span></td>
          <td class="right"><form method="POST" action="{{ route('staff.reservations.confirm', $r) }}">@csrf<button class="btn btn-dark btn-sm">Confirm</button></form></td>
        </tr>
      @empty
        <tr><td class="empty">No pending requests.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Recent payments</h2><a href="{{ route('staff.payments.index') }}" class="small">All payments →</a></div>
    <div class="table-wrap"><table><tbody>
      @forelse($recentPayments as $p)
        <tr>
          <td>{{ $p->reservation->guest->full_name }}<span class="t-sub">{{ $p->methodLabel() }} · {{ $p->paid_at->diffForHumans() }}</span></td>
          <td class="right nowrap"><strong>{{ kes($p->amount) }}</strong></td>
        </tr>
      @empty
        <tr><td class="empty">No payments recorded yet.</td></tr>
      @endforelse
    </tbody></table></div>
  </div>
</div>
@endsection
