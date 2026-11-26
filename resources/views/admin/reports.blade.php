@extends('layouts.staff')
@section('title', 'Reports')
@section('subtitle', $from->format('j M Y').' – '.$to->format('j M Y'))
@section('actions')
  <a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-light">Export CSV</a>
  <button onclick="window.print()" class="btn btn-light no-print">Print</button>
@endsection

@section('content')
<form class="filters card no-print" method="GET">
  <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $from->toDateString() }}"></div>
  <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $to->toDateString() }}"></div>
  <button class="btn btn-dark">Run report</button>
  <div class="seg">
    <a href="?from={{ today()->startOfMonth()->toDateString() }}&to={{ today()->endOfMonth()->toDateString() }}">This month</a>
    <a href="?from={{ today()->subMonthNoOverflow()->startOfMonth()->toDateString() }}&to={{ today()->subMonthNoOverflow()->endOfMonth()->toDateString() }}">Last month</a>
    <a href="?from={{ today()->subDays(29)->toDateString() }}&to={{ today()->toDateString() }}">Last 30 days</a>
  </div>
</form>

<div class="grid g-4 mt">
  <div class="card stat accent"><div class="label">Occupancy rate</div><div class="value">{{ $summary['occupancy'] }}%</div><div class="note">{{ $summary['room_nights'] }} room-nights sold</div></div>
  <div class="card stat"><div class="label">Payments collected</div><div class="value" style="font-size:1.6rem">{{ kes($summary['revenue']) }}</div></div>
  <div class="card stat"><div class="label">Average nightly rate</div><div class="value" style="font-size:1.6rem">{{ kes($summary['adr']) }}</div><div class="note">billed ÷ room-nights</div></div>
  <div class="card stat"><div class="label">Reservations made</div><div class="value">{{ $summary['new_reservations'] }}</div><div class="note" style="color:var(--red)">{{ $summary['cancellations'] }} cancelled · {{ $summary['guests'] }} guests stayed</div></div>
</div>

@php
  $w = 720; $h = 200; $pad = 28; $n = max(1, count($daily) - 1);
  $pts = collect($daily)->values()->map(fn ($d, $i) => [$pad + $i * ($w - 2 * $pad) / $n, $h - $pad - ($d['occupancy'] / 100) * ($h - 2 * $pad)]);
  $line = $pts->map(fn ($p) => round($p[0], 1).','.round($p[1], 1))->implode(' ');
  $area = 'M'.$pad.','.($h - $pad).' L'.$line.' L'.($w - $pad).','.($h - $pad).' Z';
  $maxRev = max(1, collect($revenueDaily)->max('amount'));
  $step = max(1, (int) ceil(count($daily) / 10));
@endphp

<div class="grid g-main mt">
  <div class="card">
    <div class="card-head"><h2>Daily occupancy</h2><p>% of rooms occupied each night</p></div>
    <svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none" role="img" aria-label="Occupancy line chart">
      <defs><linearGradient id="occ" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#a5853c" stop-opacity=".35"/><stop offset="1" stop-color="#a5853c" stop-opacity="0"/></linearGradient></defs>
      @foreach([0, 25, 50, 75, 100] as $g)
        @php $y = $h - $pad - $g / 100 * ($h - 2 * $pad); @endphp
        <line x1="{{ $pad }}" x2="{{ $w - $pad }}" y1="{{ $y }}" y2="{{ $y }}" stroke="rgba(49,61,51,.1)"/>
        <text x="2" y="{{ $y + 3 }}">{{ $g }}%</text>
      @endforeach
      <path d="{{ $area }}" fill="url(#occ)"/>
      <polyline points="{{ $line }}" fill="none" stroke="#526044" stroke-width="2.2" stroke-linejoin="round"/>
      @foreach($pts as $i => $p)
        <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="2.6" fill="#a5853c"><title>{{ $daily[$i]['date'] }}: {{ $daily[$i]['occupancy'] }}%</title></circle>
        @if($i % $step === 0)<text x="{{ $p[0] }}" y="{{ $h - 8 }}" text-anchor="middle">{{ $daily[$i]['date'] }}</text>@endif
      @endforeach
    </svg>
  </div>
  <div class="card">
    <div class="card-head"><h2>Payments by method</h2></div>
    @php $tot = max(1, $byMethod->sum('total')); @endphp
    @forelse($byMethod as $m)
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between" class="small"><span>{{ \App\Models\Payment::METHODS[$m->method] ?? $m->method }} <span class="muted">({{ $m->n }})</span></span><strong>{{ kes($m->total) }}</strong></div>
        <div class="progress"><i style="width:{{ $m->total / $tot * 100 }}%"></i></div>
      </div>
    @empty
      <p class="empty">No payments in this period.</p>
    @endforelse
  </div>
</div>

<div class="card mt">
  <div class="card-head"><h2>Daily payments collected</h2></div>
  <div class="bars">
    @foreach($revenueDaily as $d)
      <div class="bar"><i style="height:{{ max(1, $d['amount'] / $maxRev * 100) }}%" data-tip="{{ $d['date'] }} · {{ kes($d['amount']) }}"></i>
        <span>{{ $loop->index % $step === 0 ? $d['date'] : '' }}</span></div>
    @endforeach
  </div>
</div>

<div class="grid g-3 mt">
  <div class="card">
    <div class="card-head"><h2>Room-type performance</h2></div>
    <table><thead><tr><th>Type</th><th class="right">Stays</th><th class="right">Nights</th><th class="right">Billed</th></tr></thead><tbody>
      @foreach($byType as $t)<tr><td>{{ $t['name'] }}</td><td class="right">{{ $t['stays'] }}</td><td class="right">{{ $t['nights'] }}</td><td class="right nowrap">{{ kes($t['billed']) }}</td></tr>@endforeach
    </tbody></table>
  </div>
  <div class="card">
    <div class="card-head"><h2>Reservations by status</h2></div>
    <ul class="legend">@foreach(\App\Models\Reservation::STATUSES as $k => $label)<li>{!! status_badge($k, $label) !!}<strong style="margin-left:auto">{{ $byStatus[$k] ?? 0 }}</strong></li>@endforeach</ul>
  </div>
  <div class="card">
    <div class="card-head"><h2>Booking channels</h2></div>
    <ul class="legend">@foreach(\App\Models\Reservation::SOURCES as $k => $label)<li>{{ $label }}<strong style="margin-left:auto">{{ $bySource[$k] ?? 0 }}</strong></li>@endforeach</ul>
  </div>
</div>
@endsection
