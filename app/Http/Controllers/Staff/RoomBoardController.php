<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Live room-status board (housekeeping state) for staff. */
class RoomBoardController extends Controller
{
    public function index(Request $request)
    {
        $rooms = Room::with('roomType')
            ->when($request->query('type'), fn ($q, $t) => $q->where('room_type_id', $t))
            ->orderBy('floor')->orderBy('room_number')->get();

        $current = Reservation::with('guest')->where('status', 'checked_in')->get()->keyBy('room_id');
        $next = Reservation::with('guest')->where('status', 'confirmed')
            ->whereDate('check_in_date', '>=', today())->orderBy('check_in_date')->get()
            ->unique('room_id')->keyBy('room_id');

        return view('staff.rooms', [
            'floors' => $rooms->groupBy(fn ($r) => $r->floor ?: 'Other'),
            'current' => $current,
            'next' => $next,
            'types' => RoomType::orderBy('sort_order')->get(),
            'type' => $request->query('type'),
        ]);
    }

    public function updateStatus(Request $request, Room $room)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['available', 'cleaning', 'maintenance'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $occupied = Reservation::where('room_id', $room->id)->where('status', 'checked_in')->exists();
        if ($occupied) {
            return back()->with('error', "Room {$room->room_number} has a checked-in guest. Check the guest out before changing its status.");
        }

        $room->update($data);

        if ($request->wantsJson()) {
            return response()->json(['status' => $room->status, 'label' => $room->statusLabel()]);
        }

        return back()->with('success', "Room {$room->room_number} marked as {$room->statusLabel()}.");
    }
}
