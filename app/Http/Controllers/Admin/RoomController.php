<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Room records (room numbers, floors, type). */
class RoomController extends Controller
{
    public function index()
    {
        return view('admin.rooms.index', [
            'rooms' => Room::with('roomType')->withCount('reservations')->orderBy('room_number')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.rooms.form', ['room' => new Room(['status' => 'available']), 'types' => RoomType::orderBy('sort_order')->get()]);
    }

    public function store(Request $request)
    {
        $room = Room::create($this->validated($request));

        return redirect()->route('admin.rooms.index')->with('success', "Room {$room->room_number} added.");
    }

    public function edit(Room $room)
    {
        return view('admin.rooms.form', ['room' => $room, 'types' => RoomType::orderBy('sort_order')->get()]);
    }

    public function update(Request $request, Room $room)
    {
        $data = $this->validated($request, $room);
        if ($data['status'] !== $room->status && $room->reservations()->where('status', 'checked_in')->exists()) {
            return back()->withInput()->with('error', 'This room has a checked-in guest; its status is managed by check-out.');
        }
        $room->update($data);

        return redirect()->route('admin.rooms.index')->with('success', "Room {$room->room_number} updated.");
    }

    public function destroy(Room $room)
    {
        if ($room->reservations()->exists()) {
            return back()->with('error', "Room {$room->room_number} has reservation history and cannot be deleted. Set it to maintenance instead.");
        }
        $room->delete();

        return back()->with('success', 'Room deleted.');
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'room_number' => ['required', 'string', 'max:20', Rule::unique('rooms')->ignore($room)],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'floor' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['available', 'cleaning', 'maintenance', ...($room?->status === 'occupied' ? ['occupied'] : [])])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
