@extends('layouts.staff')
@section('title', $guest->full_name)
@section('subtitle', 'Guest since '.$guest->created_at->format('j M Y'))
@section('actions')
  <a href="{{ route('staff.reservations.create', ['guest_id' => $guest->id]) }}" class="btn btn-primary">+ New reservation</a>
  <a href="{{ route('staff.guests.edit', $guest) }}" class="btn btn-light">Edit</a>
@endsection

@section('content')
<div class="grid g-main">
  <div class="card">
    <div class="card-head"><h2>Stay history</h2></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Reference</th><th>Room</th><th>Dates</th><th>Status</th><th class="right">Total</th><th class="right">Balance</th></tr></thead>
      <tbody>
      @forelse($guest->reservations as $r)
        <tr>
          <td><a class="row-link mono" href="{{ route('staff.reservations.show', $r) }}">{{ $r->reference }}</a></td>
          <td>{{ $r->room->room_number }}<span class="t-sub">{{ $r->room->roomType->name }}</span></td>
          <td class="small nowrap">{{ $r->check_in_date->format('j M Y') }} → {{ $r->check_out_date->format('j M Y') }}</td>
          <td>{!! status_badge($r->status, $r->statusLabel()) !!}</td>
          <td class="right nowrap">{{ kes($r->total_amount) }}</td>
          <td class="right nowrap" @if($r->balance() > 0 && $r->status !== 'cancelled') style="color:var(--red)" @endif>{{ $r->status === 'cancelled' ? '—' : kes($r->balance()) }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">No reservations yet.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
  <div>
    <div class="card">
      <div class="card-head"><h2>Details</h2></div>
      <dl class="dl">
        <dt>Phone</dt><dd>{{ $guest->phone ?: '—' }}</dd>
        <dt>Email</dt><dd>{{ $guest->email ?: '—' }}</dd>
        <dt>ID / Passport</dt><dd>{{ $guest->id_number ?: '—' }}</dd>
        <dt>Nationality</dt><dd>{{ $guest->nationality ?: '—' }}</dd>
        <dt>Address</dt><dd>{{ $guest->address ?: '—' }}</dd>
        @if($guest->notes)<dt>Notes</dt><dd>{{ $guest->notes }}</dd>@endif
      </dl>
    </div>
    <div class="card">
      <div class="grid g-2">
        <div class="stat"><div class="label">Total paid</div><div class="value" style="font-size:1.4rem">{{ kes($totalPaid) }}</div></div>
        <div class="stat"><div class="label">Nights stayed</div><div class="value" style="font-size:1.4rem">{{ $nights }}</div></div>
      </div>
    </div>
    @if(auth()->user()->isAdmin() && $guest->reservations->isEmpty())
      <form method="POST" action="{{ route('staff.guests.destroy', $guest) }}" data-confirm="Delete this guest record permanently?" class="mt">
        @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete guest record</button>
      </form>
    @endif
  </div>
</div>
@endsection
