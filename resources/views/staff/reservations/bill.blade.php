@extends('layouts.staff')
@section('title', 'Bill · '.$reservation->reference)
@section('actions')
  <button onclick="window.print()" class="btn btn-primary no-print">Print / Save PDF</button>
  <a href="{{ route('staff.reservations.show', $reservation) }}" class="btn btn-light no-print">Back</a>
@endsection

@section('content')
@php $r = $reservation; @endphp
<div class="doc">
  @include('partials.doc-head', ['docTitle' => 'Guest Bill', 'docNo' => $r->reference, 'docDate' => now()])
  <div class="grid g-2 mb">
    <div><p class="small muted" style="margin:0">Billed to</p>
      <strong>{{ $r->guest->full_name }}</strong><br><span class="small">{{ $r->guest->phone }}<br>{{ $r->guest->email }}</span></div>
    <div><p class="small muted" style="margin:0">Stay</p>
      <span class="small">Room {{ $r->room->room_number }} — {{ $r->room->roomType->name }}<br>
      {{ $r->check_in_date->format('j M Y') }} to {{ $r->check_out_date->format('j M Y') }} ({{ $r->nights() }} night(s))<br>
      Status: {{ $r->statusLabel() }}</span></div>
  </div>
  <table>
    <thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Rate</th><th class="right">Amount</th></tr></thead>
    <tbody>
      <tr><td>Accommodation — {{ $r->room->roomType->name }}</td><td class="right">{{ $r->nights() }}</td><td class="right">{{ kes($r->nightly_rate, 2) }}</td><td class="right">{{ kes($r->total_amount, 2) }}</td></tr>
      @foreach($r->payments as $p)
        <tr><td class="small">Payment {{ $p->receipt_number }} · {{ $p->methodLabel() }} · {{ $p->paid_at->format('j M Y') }}</td><td></td><td></td><td class="right">− {{ kes($p->amount, 2) }}</td></tr>
      @endforeach
    </tbody>
  </table>
  <div class="money" style="max-width:320px;margin:18px 0 0 auto">
    <div><span>Total charges</span><span>{{ kes($r->total_amount, 2) }}</span></div>
    <div><span>Total paid</span><span>{{ kes($r->amountPaid(), 2) }}</span></div>
    <div class="total"><span>Balance due</span><span class="{{ $r->balance() > 0 ? 'due' : 'clear' }}">{{ kes($r->balance(), 2) }}</span></div>
  </div>
  <p class="small muted mt">Thank you for staying with {{ config('vivet.name') }}.</p>
</div>
@endsection
