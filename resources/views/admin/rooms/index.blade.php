@extends('layouts.staff')
@section('title', 'Rooms')
@section('subtitle', 'Room numbers, floors and room types')
@section('actions')<a href="{{ route('admin.rooms.create') }}" class="btn btn-primary">+ Add room</a>@endsection

@section('content')
<div class="card">
  <div class="table-wrap"><table>
    <thead><tr><th>Room</th><th>Type</th><th>Floor</th><th>Status</th><th>Notes</th><th class="right">Bookings</th><th></th></tr></thead>
    <tbody>
    @foreach($rooms as $room)
      <tr>
        <td><strong style="font-family:Georgia;font-size:1.1rem">{{ $room->room_number }}</strong></td>
        <td>{{ $room->roomType->name }}</td>
        <td>{{ $room->floor ?: '—' }}</td>
        <td>{!! status_badge($room->status, $room->statusLabel()) !!}</td>
        <td class="small muted">{{ $room->notes ?: '—' }}</td>
        <td class="right">{{ $room->reservations_count }}</td>
        <td class="right nowrap">
          <a href="{{ route('admin.rooms.edit', $room) }}" class="btn btn-light btn-sm">Edit</a>
          @if(! $room->reservations_count)
            <form class="inline" method="POST" action="{{ route('admin.rooms.destroy', $room) }}" data-confirm="Delete room {{ $room->room_number }}?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@endsection
