<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;

/** Check-in and Check-out module. */
class FrontDeskController extends Controller
{
    public function __construct(private ReservationService $service) {}

    public function index()
    {
        $with = ['guest', 'room.roomType', 'payments'];

        return view('staff.front-desk', [
            'arrivals' => Reservation::with($with)->where('status', 'confirmed')
                ->whereDate('check_in_date', '<=', today())->orderBy('check_in_date')->get(),
            'upcoming' => Reservation::with($with)->where('status', 'confirmed')
                ->whereDate('check_in_date', '>', today())->whereDate('check_in_date', '<=', today()->addDays(3))
                ->orderBy('check_in_date')->get(),
            'inHouse' => Reservation::with($with)->where('status', 'checked_in')->orderBy('check_out_date')->get(),
        ]);
    }

    public function checkIn(Request $request, Reservation $reservation)
    {
        $data = $request->validate(['id_number' => ['nullable', 'string', 'max:40']]);
        $this->service->checkIn($reservation->load('room', 'guest'), $data['id_number'] ?? null);

        return back()->with('success', "{$reservation->guest->full_name} checked in to room {$reservation->room->room_number}.");
    }

    public function checkOut(Request $request, Reservation $reservation)
    {
        $reservation->load('room', 'guest', 'payments');

        if ($reservation->balance() > 0 && ! $request->boolean('acknowledge_balance')) {
            return back()->with('error', 'This stay has an outstanding balance of KES '.number_format($reservation->balance(), 2)
                .'. Record the payment first, or tick "check out with balance" to proceed.');
        }

        $this->service->checkOut($reservation);

        return back()->with('success', "{$reservation->guest->full_name} checked out. Room {$reservation->room->room_number} marked for cleaning.");
    }
}
