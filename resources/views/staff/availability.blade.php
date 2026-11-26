@extends('layouts.staff')
@section('title', 'Availability')
@section('subtitle', 'Room availability for the next 14 days — click a free cell to book it')
@section('actions')
  <a href="{{ route('staff.availability', ['start' => $start->copy()->subDays(14)->toDateString()]) }}" class="btn btn-light">‹ Earlier</a>
  <a href="{{ route('staff.availability') }}" class="btn btn-light">Today</a>
  <a href="{{ route('staff.availability', ['start' => $start->copy()->addDays(14)->toDateString()]) }}" class="btn btn-light">Later ›</a>
@endsection

@section('content')
<div class="legend-row mb">
  <span style="--c:#c99a3a">Pending</span><span style="--c:var(--blue)">Confirmed</span><span style="--c:var(--green)">Checked in</span>
  <span style="--c:#f0c9c3">Maintenance</span>
</div>
<div class="cal-wrap">
  <table class="cal">
    <thead><tr>
      <th style="position:sticky;left:0;z-index:3;text-align:left;padding-left:12px">Room</th>
      @foreach($days as $d)
        <th @class(['today' => $d->isToday(), 'weekend' => $d->isWeekend()])>{{ $d->format('D') }}<br><strong style="font-size:.85rem">{{ $d->format('j') }}</strong><br>{{ $d->format('M') }}</th>
      @endforeach
    </tr></thead>
    <tbody>
    @foreach($rooms as $room)
      <tr>
        <td class="room"><strong>{{ $room->room_number }}</strong><small>{{ $room->roomType->name }}</small></td>
        @foreach($days as $d)
          @php
            $key = $d->toDateString(); $res = $grid[$room->id][$key] ?? null;
            $prev = $grid[$room->id][$d->copy()->subDay()->toDateString()] ?? null;
            $nextR = $grid[$room->id][$d->copy()->addDay()->toDateString()] ?? null;
          @endphp
          @if($res)
            @php $isStart = ! $prev || $prev->id !== $res->id; $isEnd = ! $nextR || $nextR->id !== $res->id; @endphp
            <td class="busy">
              <a class="blk {{ $res->status }} {{ $isStart ? 'start' : '' }} {{ $isEnd ? 'end' : '' }}" href="{{ route('staff.reservations.show', $res) }}"
                 title="{{ $res->reference }} · {{ $res->guest->full_name }} · {{ $res->check_in_date->format('j M') }}–{{ $res->check_out_date->format('j M') }}">{{ $isStart ? $res->guest->first_name : '' }}</a>
            </td>
          @elseif($room->status === 'maintenance')
            <td class="maint" title="Under maintenance"></td>
          @elseif($d->lt(today()))
            <td style="background:var(--panel-2)"></td>
          @else
            <td class="free"><a href="{{ route('staff.reservations.create', ['room_id' => $room->id, 'check_in' => $key, 'check_out' => $d->copy()->addDay()->toDateString()]) }}" aria-label="Book room {{ $room->room_number }} on {{ $d->format('j M') }}">+</a></td>
          @endif
        @endforeach
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
