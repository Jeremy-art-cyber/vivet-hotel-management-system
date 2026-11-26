@extends('layouts.staff')
@section('title', 'Reservations')
@section('subtitle', 'Create, confirm and manage bookings')
@section('actions')<a href="{{ route('staff.reservations.create') }}" class="btn btn-primary">+ New reservation</a>@endsection

@section('content')
<div class="card">
  <div class="seg mb" role="tablist" aria-label="Filter by status">
    <a href="{{ route('staff.reservations.index', request()->except('status', 'page')) }}" @class(['on' => ! $status])>All <small>{{ $counts->sum() }}</small></a>
    @foreach(\App\Models\Reservation::STATUSES as $k => $label)
      <a href="{{ route('staff.reservations.index', array_merge(request()->except('page'), ['status' => $k])) }}" @class(['on' => $status === $k])>{{ $label }} <small>{{ $counts[$k] ?? 0 }}</small></a>
    @endforeach
  </div>
  <form class="filters" method="GET">
    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <div class="field grow"><label for="q">Search</label><input id="q" type="search" name="q" value="{{ $q }}" placeholder="Reference, guest name, phone or room number"></div>
    <div class="field"><label for="from">Staying from</label><input id="from" type="date" name="from" value="{{ request('from') }}"></div>
    <div class="field"><label for="to">to</label><input id="to" type="date" name="to" value="{{ request('to') }}"></div>
    <button class="btn btn-dark">Filter</button>
    @if($q || request('from') || request('to'))<a href="{{ route('staff.reservations.index', ['status' => $status]) }}" class="btn btn-light">Clear</a>@endif
  </form>

  <div class="table-wrap"><table>
    <thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th>Source</th><th class="right">Total</th><th class="right">Balance</th></tr></thead>
    <tbody>
    @forelse($reservations as $r)
      <tr>
        <td><a class="row-link mono" href="{{ route('staff.reservations.show', $r) }}">{{ $r->reference }}</a></td>
        <td>{{ $r->guest->full_name }}<span class="t-sub">{{ $r->guest->phone }}</span></td>
        <td>{{ $r->room->room_number }}<span class="t-sub">{{ $r->room->roomType->name }}</span></td>
        <td class="nowrap small">{{ $r->check_in_date->format('j M') }} → {{ $r->check_out_date->format('j M Y') }}<span class="t-sub">{{ $r->nights() }} night(s) · {{ $r->number_of_guests }} guest(s)</span></td>
        <td>{!! status_badge($r->status, $r->statusLabel()) !!}</td>
        <td class="small">{{ $r->sourceLabel() }}</td>
        <td class="right nowrap">{{ kes($r->total_amount) }}</td>
        <td class="right nowrap" @if($r->balance() > 0 && $r->status !== 'cancelled') style="color:var(--red)" @endif>{{ $r->status === 'cancelled' ? '—' : kes($r->balance()) }}</td>
      </tr>
    @empty
      <tr><td colspan="8" class="empty">No reservations match these filters.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $reservations->links() }}
</div>
@endsection
