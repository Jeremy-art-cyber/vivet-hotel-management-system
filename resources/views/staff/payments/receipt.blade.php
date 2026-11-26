@extends('layouts.staff')
@section('title', 'Receipt '.$payment->receipt_number)
@section('actions')
  <button onclick="window.print()" class="btn btn-primary no-print">Print / Save PDF</button>
  <a href="{{ route('staff.reservations.show', $payment->reservation) }}" class="btn btn-light no-print">Back</a>
@endsection

@section('content')
@php $r = $payment->reservation; @endphp
<div class="doc" style="max-width:560px">
  @include('partials.doc-head', ['docTitle' => 'Payment Receipt', 'docNo' => $payment->receipt_number, 'docDate' => $payment->paid_at])
  <dl class="dl">
    <dt>Received from</dt><dd>{{ $r->guest->full_name }}</dd>
    <dt>Reservation</dt><dd class="mono">{{ $r->reference }}</dd>
    <dt>Stay</dt><dd>Room {{ $r->room->room_number }} · {{ $r->check_in_date->format('j M') }} – {{ $r->check_out_date->format('j M Y') }}</dd>
    <dt>Method</dt><dd>{{ $payment->methodLabel() }}</dd>
    @if($payment->transaction_reference)<dt>Reference</dt><dd class="mono">{{ $payment->transaction_reference }}</dd>@endif
    <dt>Received by</dt><dd>{{ $payment->receiver?->name ?? '—' }}</dd>
  </dl>
  <div style="text-align:center;margin:26px 0;padding:18px;border:1px dashed var(--gold);border-radius:12px">
    <div class="small muted">Amount received</div>
    <div style="font-family:Georgia;font-size:2.2rem">{{ kes($payment->amount, 2) }}</div>
  </div>
  <div class="money">
    <div><span>Bill total</span><span>{{ kes($r->total_amount, 2) }}</span></div>
    <div><span>Total paid to date</span><span>{{ kes($r->amountPaid(), 2) }}</span></div>
    <div class="total"><span>Remaining balance</span><span>{{ kes($r->balance(), 2) }}</span></div>
  </div>
</div>
@endsection
