<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AvailabilityController extends Controller
{
    public function __construct(private AvailabilityService $availability) {}

    /** Rooms × days occupancy calendar. */
    public function calendar(Request $request)
    {
        $start = Carbon::parse($request->query('start', today()->toDateString()))->startOfDay();
        $days = 14;

        return view('staff.availability', [
            'start' => $start,
            'days' => collect(range(0, $days - 1))->map(fn ($i) => $start->copy()->addDays($i)),
            'rooms' => Room::with('roomType')->orderBy('room_number')->get(),
            'grid' => $this->availability->occupancyGrid($start, $days),
        ]);
    }

    /** JSON list of rooms free for a date range — used by the reservation form. */
    public function rooms(Request $request)
    {
        $data = $request->validate([
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date'],
            'guests' => ['nullable', 'integer', 'min:1'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $errors = $this->availability->validateDates($data['check_in'], $data['check_out'], allowPast: (bool) ($data['ignore'] ?? false));
        if ($errors) {
            return response()->json(['errors' => $errors, 'rooms' => []], 422);
        }

        $nights = Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out']));
        $rooms = $this->availability->availableRooms($data['check_in'], $data['check_out'], null, (int) ($data['guests'] ?? 1), $data['ignore'] ?? null);

        return response()->json([
            'nights' => (int) $nights,
            'rooms' => $rooms->map(fn ($r) => [
                'id' => $r->id,
                'number' => $r->room_number,
                'floor' => $r->floor,
                'type' => $r->roomType->name,
                'max' => $r->roomType->max_occupancy,
                'rate' => (float) $r->roomType->base_rate,
                'total' => round((float) $r->roomType->base_rate * $nights, 2),
                'status' => $r->status,
            ])->values(),
        ]);
    }
}
