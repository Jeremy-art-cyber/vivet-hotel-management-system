<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = today();
        $totalRooms = Room::count();
        $inHouse = Reservation::where('status', 'checked_in')->count();

        $arrivals = Reservation::with(['guest', 'room.roomType'])
            ->where('status', 'confirmed')->whereDate('check_in_date', '<=', $today)
            ->orderBy('check_in_date')->get();

        $departures = Reservation::with(['guest', 'room.roomType'])
            ->where('status', 'checked_in')->whereDate('check_out_date', '<=', $today)
            ->orderBy('check_out_date')->get();

        $pending = Reservation::with(['guest', 'room.roomType'])
            ->where('status', 'pending')->latest()->take(6)->get();

        // 14-day forecast: rooms booked per night.
        $forecast = collect(range(0, 13))->map(function ($i) use ($today, $totalRooms) {
            $day = $today->copy()->addDays($i);
            $booked = Reservation::blocking()
                ->whereDate('check_in_date', '<=', $day)->whereDate('check_out_date', '>', $day)->count();

            return [
                'date' => $day->format('D j'),
                'booked' => $booked,
                'rate' => $totalRooms ? round($booked / $totalRooms * 100) : 0,
            ];
        });

        $outstanding = Reservation::with('payments')->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->get()->sum(fn ($r) => max(0, $r->balance()));

        return view('staff.dashboard', [
            'stats' => [
                'total_rooms' => $totalRooms,
                'in_house' => $inHouse,
                'occupancy' => $totalRooms ? round($inHouse / $totalRooms * 100) : 0,
                'available' => Room::where('status', 'available')->count(),
                'pending' => Reservation::where('status', 'pending')->count(),
                'revenue_today' => (float) Payment::whereDate('paid_at', $today)->sum('amount'),
                'revenue_month' => (float) Payment::whereBetween('paid_at', [$today->copy()->startOfMonth(), now()])->sum('amount'),
                'outstanding' => $outstanding,
            ],
            'roomStatus' => Room::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'arrivals' => $arrivals,
            'departures' => $departures,
            'pending' => $pending,
            'forecast' => $forecast,
            'recentPayments' => Payment::with('reservation.guest')->latest('paid_at')->take(5)->get(),
        ]);
    }
}
