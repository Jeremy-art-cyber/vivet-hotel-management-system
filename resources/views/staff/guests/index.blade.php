@extends('layouts.staff')
@section('title', 'Guests')
@section('subtitle', 'Register and retrieve guest records')
@section('actions')<a href="{{ route('staff.guests.create') }}" class="btn btn-primary">+ Register guest</a>@endsection

@section('content')
<div class="card">
  <form class="filters" method="GET">
    <div class="field grow"><label for="q">Search</label><input id="q" type="search" name="q" value="{{ $q }}" placeholder="Name, phone, email or ID number"></div>
    <button class="btn btn-dark">Search</button>
    @if($q)<a href="{{ route('staff.guests.index') }}" class="btn btn-light">Clear</a>@endif
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Guest</th><th>Phone</th><th>Email</th><th>ID / Passport</th><th class="right">Stays</th><th></th></tr></thead>
    <tbody>
      @forelse($guests as $g)
        <tr>
          <td><a class="row-link" href="{{ route('staff.guests.show', $g) }}">{{ $g->full_name }}</a>@if($g->nationality)<span class="t-sub">{{ $g->nationality }}</span>@endif</td>
          <td class="nowrap">{{ $g->phone ?: '—' }}</td>
          <td>{{ $g->email ?: '—' }}</td>
          <td>{{ $g->id_number ?: '—' }}</td>
          <td class="right">{{ $g->reservations_count }}</td>
          <td class="right"><a href="{{ route('staff.reservations.create', ['guest_id' => $g->id]) }}" class="btn btn-light btn-sm">Book</a></td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">No guests found{{ $q ? ' for "'.$q.'"' : '' }}.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  {{ $guests->links() }}
</div>
@endsection
