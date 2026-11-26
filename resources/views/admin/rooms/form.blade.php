@extends('layouts.staff')
@section('title', $room->exists ? 'Edit room '.$room->room_number : 'Add room')

@section('content')
<form method="POST" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" class="card" style="max-width:700px">
  @csrf @if($room->exists) @method('PUT') @endif
  <div class="form-grid">
    <div class="field"><label for="room_number">Room number *</label><input id="room_number" name="room_number" value="{{ old('room_number', $room->room_number) }}" required></div>
    <div class="field"><label for="room_type_id">Room type *</label>
      <select id="room_type_id" name="room_type_id">@foreach($types as $t)<option value="{{ $t->id }}" @selected(old('room_type_id', $room->room_type_id) == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
    <div class="field"><label for="floor">Floor</label><input id="floor" name="floor" value="{{ old('floor', $room->floor) }}"></div>
    <div class="field"><label for="status">Status *</label>
      <select id="status" name="status">
        @foreach(\App\Models\Room::STATUSES as $k => $label)
          @continue($k === 'occupied' && $room->status !== 'occupied')
          <option value="{{ $k }}" @selected(old('status', $room->status) === $k)>{{ $label }}</option>
        @endforeach
      </select></div>
    <div class="field full"><label for="notes">Notes</label><textarea id="notes" name="notes">{{ old('notes', $room->notes) }}</textarea></div>
  </div>
  <div class="btn-row mt"><button class="btn btn-primary">Save</button><a href="{{ route('admin.rooms.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
