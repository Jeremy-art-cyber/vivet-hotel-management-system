@extends('layouts.staff')
@section('title', 'Record payment')
@section('subtitle', $reservation->reference.' · '.$reservation->guest->full_name)

@section('content')
@php $bal = $reservation->balance(); @endphp
<div class="grid g-main">
  <form method="POST" action="{{ route('staff.payments.store', $reservation) }}" class="card">
    @csrf
    @if($bal <= 0)
      <div class="alert alert-success">This reservation is fully paid.</div>
    @endif
    <div class="form-grid">
      <div class="field"><label for="amount">Amount (KES) *</label>
        <input type="number" id="amount" name="amount" step="0.01" min="1" max="{{ $bal }}" value="{{ old('amount', $bal > 0 ? $bal : '') }}" @class(['is-invalid' => $errors->has('amount')])>
        <span class="hint">Outstanding: {{ kes($bal, 2) }}</span></div>
      <div class="field"><label>Method *</label>
        <div class="seg" id="methods">
          @foreach(\App\Models\Payment::METHODS as $k => $label)
            <label><input type="radio" name="method" value="{{ $k }}" @checked(old('method', 'cash') === $k)><span>{{ $label }}</span></label>
          @endforeach
        </div></div>
      <div class="field full" id="refField"><label for="transaction_reference">Transaction reference <span id="refReq"></span></label>
        <input id="transaction_reference" name="transaction_reference" value="{{ old('transaction_reference') }}" maxlength="60" placeholder="e.g. M-Pesa confirmation code" style="text-transform:uppercase" @class(['is-invalid' => $errors->has('transaction_reference')])></div>
      <div class="field full"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="500">{{ old('notes') }}</textarea></div>
    </div>
    <p class="small muted mt">Payments are recorded manually; no payment gateway is connected in this version.</p>
    <div class="btn-row mt">
      <button class="btn btn-primary" @disabled($bal <= 0)>Record payment</button>
      <a href="{{ route('staff.reservations.show', $reservation) }}" class="btn btn-light">Cancel</a>
    </div>
  </form>
  <aside class="card">
    <div class="card-head"><h2>Bill</h2></div>
    <div class="money">
      <div><span>Room {{ $reservation->room->room_number }} · {{ $reservation->nights() }} night(s)</span><span>{{ kes($reservation->total_amount, 2) }}</span></div>
      <div><span>Already paid</span><span>{{ kes($reservation->amountPaid(), 2) }}</span></div>
      <div class="total"><span>Balance</span><span class="due">{{ kes($bal, 2) }}</span></div>
    </div>
  </aside>
</div>
@endsection

@push('scripts')
<script>
  (function () {
    const req = document.getElementById('refReq');
    const sync = () => {
      const m = document.querySelector('input[name=method]:checked')?.value;
      req.textContent = m && m !== 'cash' ? '*' : '(optional)';
    };
    document.querySelectorAll('input[name=method]').forEach((r) => r.addEventListener('change', sync));
    sync();
  })();
</script>
@endpush
