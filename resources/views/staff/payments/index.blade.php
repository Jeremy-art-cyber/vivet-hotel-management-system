@extends('layouts.staff')
@section('title', 'Payments')
@section('subtitle', 'Payments recorded against reservations')

@section('content')
<div class="grid g-4 mb">
  <div class="card stat accent"><div class="label">Total in period</div><div class="value" style="font-size:1.5rem">{{ kes($total) }}</div><div class="note">{{ \Illuminate\Support\Carbon::parse($from)->format('j M') }} – {{ \Illuminate\Support\Carbon::parse($to)->format('j M Y') }}</div></div>
  @foreach(\App\Models\Payment::METHODS as $k => $label)
    @continue($k === 'bank_transfer' && ! isset($byMethod[$k]))
    <div class="card stat"><div class="label">{{ $label }}</div><div class="value" style="font-size:1.5rem">{{ kes($byMethod[$k] ?? 0) }}</div></div>
  @endforeach
</div>

<div class="card">
  <form class="filters" method="GET">
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <div class="field"><label for="method">Method</label>
      <select id="method" name="method"><option value="">All methods</option>
        @foreach(\App\Models\Payment::METHODS as $k => $label)<option value="{{ $k }}" @selected($method === $k)>{{ $label }}</option>@endforeach
      </select></div>
    <button class="btn btn-dark">Apply</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Receipt</th><th>Date</th><th>Guest</th><th>Reservation</th><th>Method</th><th>Reference</th><th>Received by</th><th class="right">Amount</th></tr></thead>
    <tbody>
    @forelse($payments as $p)
      <tr>
        <td><a class="mono" href="{{ route('staff.payments.receipt', $p) }}">{{ $p->receipt_number }}</a></td>
        <td class="small nowrap">{{ $p->paid_at->format('j M Y, H:i') }}</td>
        <td>{{ $p->reservation->guest->full_name }}</td>
        <td><a class="mono" href="{{ route('staff.reservations.show', $p->reservation) }}">{{ $p->reservation->reference }}</a></td>
        <td>{{ $p->methodLabel() }}</td>
        <td class="mono">{{ $p->transaction_reference ?: '—' }}</td>
        <td class="small">{{ $p->receiver?->name ?? '—' }}</td>
        <td class="right nowrap"><strong>{{ kes($p->amount, 2) }}</strong></td>
      </tr>
    @empty
      <tr><td colspan="8" class="empty">No payments in this period.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $payments->links() }}
</div>
@endsection
