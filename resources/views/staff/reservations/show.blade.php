@extends('layouts.staff')
@section('title', 'Reservation '.$reservation->reference)
@section('subtitle', $reservation->guest->full_name.' · Room '.$reservation->room->room_number)
@section('actions')
  <a href="{{ route('staff.reservations.bill', $reservation) }}" class="btn btn-light">Bill / Invoice</a>
  @if($reservation->isEditable())<a href="{{ route('staff.reservations.edit', $reservation) }}" class="btn btn-light">Edit</a>@endif
@endsection

@section('content')
@php $r = $reservation; $paid = $r->amountPaid(); $bal = $r->balance(); $pct = $r->total_amount > 0 ? min(100, $paid / $r->total_amount * 100) : 100; @endphp

{{-- Progress through the reservation lifecycle --}}
<div class="card mb">
  @php
    $steps = ['pending' => 'Requested', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked in', 'checked_out' => 'Checked out'];
    $order = array_keys($steps); $cur = array_search($r->status, $order, true);
  @endphp
  @if($r->status === 'cancelled')
    <div class="alert alert-error" style="margin:0">This reservation was cancelled {{ $r->cancelled_at?->format('j M Y, H:i') }}. The room has been released.</div>
  @else
    <div style="display:flex;gap:0;align-items:center">
      @foreach($steps as $k => $label)
        @php $i = $loop->index; $done = $cur !== false && $i <= $cur; @endphp
        <div style="flex:1;text-align:center;position:relative">
          <div style="width:30px;height:30px;margin:0 auto 6px;border-radius:50%;display:grid;place-items:center;font-size:.8rem;font-weight:700;{{ $done ? 'background:var(--sage);color:#fff' : 'background:var(--grey-bg);color:var(--muted)' }}">{{ $done ? '✓' : $i + 1 }}</div>
          <div class="small" style="{{ $done ? 'color:var(--ink);font-weight:600' : 'color:var(--muted)' }}">{{ $label }}</div>
        </div>
        @if(! $loop->last)<div style="flex:.6;height:2px;margin-bottom:22px;background:{{ $cur !== false && $i < $cur ? 'var(--sage)' : 'var(--grey-bg)' }}"></div>@endif
      @endforeach
    </div>
  @endif
</div>

<div class="grid g-main">
  <div>
    <div class="card">
      <div class="card-head"><h2>Stay details</h2>{!! status_badge($r->status, $r->statusLabel()) !!}</div>
      <dl class="dl">
        <dt>Guest</dt><dd><a href="{{ route('staff.guests.show', $r->guest) }}">{{ $r->guest->full_name }}</a> · {{ $r->guest->phone }} @if($r->guest->email)· {{ $r->guest->email }}@endif</dd>
        <dt>Room</dt><dd>{{ $r->room->room_number }} — {{ $r->room->roomType->name }} {!! status_badge($r->room->status, $r->room->statusLabel()) !!}</dd>
        <dt>Check-in</dt><dd>{{ $r->check_in_date->format('l, j F Y') }} @if($r->checked_in_at)<span class="muted small">(arrived {{ $r->checked_in_at->format('j M, H:i') }})</span>@endif</dd>
        <dt>Check-out</dt><dd>{{ $r->check_out_date->format('l, j F Y') }} @if($r->checked_out_at)<span class="muted small">(departed {{ $r->checked_out_at->format('j M, H:i') }})</span>@endif</dd>
        <dt>Nights</dt><dd>{{ $r->nights() }}</dd>
        <dt>Guests</dt><dd>{{ $r->number_of_guests }}</dd>
        <dt>Channel</dt><dd>{{ $r->sourceLabel() }}</dd>
        <dt>Requests</dt><dd>{{ $r->special_requests ?: '—' }}</dd>
        <dt>Created</dt><dd class="small">{{ $r->created_at->format('j M Y, H:i') }} by {{ $r->creator?->name ?? 'guest website' }}</dd>
      </dl>
    </div>

    <div class="card">
      <div class="card-head"><h2>Payments</h2>
        @if($r->status !== 'cancelled' && $bal > 0)<a href="{{ route('staff.payments.create', $r) }}" class="btn btn-primary btn-sm">+ Record payment</a>@endif
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Reference</th><th>Received by</th><th class="right">Amount</th></tr></thead>
        <tbody>
        @forelse($r->payments as $p)
          <tr>
            <td><a href="{{ route('staff.payments.receipt', $p) }}" class="mono">{{ $p->receipt_number }}</a></td>
            <td class="small nowrap">{{ $p->paid_at->format('j M Y, H:i') }}</td>
            <td>{{ $p->methodLabel() }}</td>
            <td class="mono">{{ $p->transaction_reference ?: '—' }}</td>
            <td class="small">{{ $p->receiver?->name ?? '—' }}</td>
            <td class="right nowrap">{{ kes($p->amount, 2) }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty">No payments recorded.</td></tr>
        @endforelse
        </tbody>
      </table></div>
    </div>
  </div>

  <aside>
    <div class="card">
      <div class="card-head"><h2>Bill</h2></div>
      <div class="money">
        <div><span>{{ $r->nights() }} night(s) × {{ kes($r->nightly_rate) }}</span><span>{{ kes($r->total_amount, 2) }}</span></div>
        <div><span>Paid</span><span>{{ kes($paid, 2) }}</span></div>
        <div class="total"><span>Balance</span><span class="{{ $bal > 0 ? 'due' : 'clear' }}">{{ kes($bal, 2) }}</span></div>
      </div>
      <div class="progress mt" aria-label="Paid {{ round($pct) }}%"><i style="width:{{ $pct }}%"></i></div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Actions</h2></div>
      <div class="btn-row" style="flex-direction:column;align-items:stretch">
        @if($r->status === 'pending')
          <form method="POST" action="{{ route('staff.reservations.confirm', $r) }}">@csrf<button class="btn btn-dark" style="width:100%">Confirm reservation</button></form>
        @endif
        @if($r->status === 'confirmed')
          @if($r->canCheckIn())
            <form method="POST" action="{{ route('staff.reservations.check-in', $r) }}">@csrf
              <input type="text" name="id_number" placeholder="Guest ID / passport no. (optional)" value="{{ $r->guest->id_number }}" class="mb" aria-label="ID number">
              <button class="btn btn-success" style="width:100%">Check in now</button></form>
          @else
            <p class="small muted">Check-in opens on {{ $r->check_in_date->format('j M Y') }}.</p>
          @endif
        @endif
        @if($r->status === 'checked_in')
          <form method="POST" action="{{ route('staff.reservations.check-out', $r) }}" @if($bal > 0) data-confirm="Balance of {{ kes($bal) }} outstanding. Check out anyway?" @endif>@csrf
            @if($bal > 0)<input type="hidden" name="acknowledge_balance" value="1">@endif
            <button class="btn btn-dark" style="width:100%">Check out</button></form>
        @endif
        @if(in_array($r->status, ['pending', 'confirmed']))
          <form method="POST" action="{{ route('staff.reservations.cancel', $r) }}" data-confirm="Cancel reservation {{ $r->reference }}? The room will be released.">@csrf
            <button class="btn btn-danger" style="width:100%">Cancel reservation</button></form>
        @endif
      </div>
    </div>
  </aside>
</div>
@endsection
