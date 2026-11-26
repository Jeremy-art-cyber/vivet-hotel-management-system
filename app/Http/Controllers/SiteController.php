<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Guest-facing website. Guests can view available rooms and submit a
 * reservation request; requests are saved as PENDING and confirmed by staff.
 */
class SiteController extends Controller
{
    public function __construct(private AvailabilityService $availability, private ReservationService $reservations) {}

    public function home()
    {
        return view('site.home', [
            'roomTypes' => RoomType::where('is_active', true)->withCount('rooms')->orderBy('sort_order')->get(),
            'showRates' => (bool) config('vivet.show_public_rates'),
        ]);
    }

    public function availability(Request $request)
    {
        $data = $request->validate([
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date'],
            'guests' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        if ($errors = $this->availability->validateDates($data['check_in'], $data['check_out'])) {
            return response()->json(['message' => $errors[0], 'errors' => ['check_out' => $errors]], 422);
        }

        $showRates = (bool) config('vivet.show_public_rates');
        $summary = $this->availability->roomTypeSummary($data['check_in'], $data['check_out'], (int) $data['guests'])
            ->map(function ($t) use ($showRates) {
                if (! $showRates) {
                    unset($t['nightly_rate'], $t['estimated_total']);
                }

                return $t;
            });

        return response()->json(['room_types' => $summary->values(), 'show_rates' => $showRates]);
    }

    public function requestReservation(Request $request)
    {
        // Honeypot: real visitors never fill the hidden "website" field.
        if (filled($request->input('website'))) {
            return response()->json(['message' => 'Request received.'], 202);
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'number_of_guests' => ['required', 'integer', 'min:1', 'max:12'],
            'room_type_id' => ['nullable', Rule::exists('room_types', 'id')->where('is_active', true)],
            'special_requests' => ['nullable', 'string', 'max:500'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'consent.accepted' => 'Please agree to Vivet Hotel using your details to respond to this request.',
            'check_out_date.after' => 'Check-out must be after check-in.',
        ]);

        if ($errors = $this->availability->validateDates($data['check_in_date'], $data['check_out_date'])) {
            throw ValidationException::withMessages(['check_out_date' => $errors]);
        }

        $room = $this->availability->availableRooms(
            $data['check_in_date'], $data['check_out_date'], $data['room_type_id'] ?? null, (int) $data['number_of_guests']
        )->first();

        if (! $room) {
            throw ValidationException::withMessages([
                'room_type_id' => 'Sorry — no room of that type is free for those dates and party size. Try other dates or another room.',
            ]);
        }

        $reservation = DB::transaction(function () use ($data, $room) {
            $guest = Guest::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);

            return $this->reservations->create($guest, $room, $data + ['status' => 'pending', 'source' => 'website']);
        });

        return response()->json([
            'message' => 'Your request has been received.',
            'reference' => $reservation->reference,
            'room_type' => $room->roomType->name,
            'check_in' => $reservation->check_in_date->format('D, j M Y'),
            'check_out' => $reservation->check_out_date->format('D, j M Y'),
            'nights' => $reservation->nights(),
        ], 201);
    }
}
