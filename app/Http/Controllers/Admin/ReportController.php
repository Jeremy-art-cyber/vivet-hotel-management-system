<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reports and Dashboard module — operational reports for management. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $days = $from->diffInDays($to) + 1;
        $rooms = max(Room::count(), 1);

        $stays = Reservation::with(['room.roomType', 'guest'])
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->whereDate('check_in_date', '<=', $to)->whereDate('check_out_date', '>', $from)->get();

        // Room-nights falling inside the range.
        $nightsIn = fn (Reservation $r) => max(0, Carbon::parse(max($r->check_in_date, $from))
            ->diffInDays(Carbon::parse(min($r->check_out_date, $to->copy()->addDay()))));
        $roomNights = $stays->sum($nightsIn);

        $daily = collect(range(0, $days - 1))->map(function ($i) use ($from, $stays, $rooms) {
            $day = $from->copy()->addDays($i);
            $occ = $stays->filter(fn ($r) => $r->check_in_date->lte($day) && $r->check_out_date->gt($day))->count();

            return ['date' => $day->format('j M'), 'occupancy' => round($occ / $rooms * 100, 1)];
        });

        $payments = Payment::whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to);
        $revenueDaily = (clone $payments)->get()->groupBy(fn ($p) => $p->paid_at->format('Y-m-d'))->map->sum('amount');

        $byType = RoomType::orderBy('sort_order')->get()->map(function ($t) use ($stays, $nightsIn) {
            $s = $stays->filter(fn ($r) => $r->room->room_type_id === $t->id);
            $n = $s->sum($nightsIn);

            return ['name' => $t->name, 'stays' => $s->count(), 'nights' => $n, 'billed' => $s->sum(fn ($r) => $nightsIn($r) * (float) $r->nightly_rate)];
        });

        $all = Reservation::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to);

        return view('admin.reports', [
            'from' => $from, 'to' => $to,
            'summary' => [
                'occupancy' => round($roomNights / ($rooms * $days) * 100, 1),
                'room_nights' => $roomNights,
                'revenue' => (float) (clone $payments)->sum('amount'),
                'adr' => $roomNights ? $byType->sum('billed') / $roomNights : 0,
                'new_reservations' => (clone $all)->count(),
                'cancellations' => (clone $all)->where('status', 'cancelled')->count(),
                'guests' => $stays->pluck('guest_id')->unique()->count(),
            ],
            'daily' => $daily,
            'revenueDaily' => collect(range(0, $days - 1))->map(fn ($i) => [
                'date' => $from->copy()->addDays($i)->format('j M'),
                'amount' => (float) ($revenueDaily[$from->copy()->addDays($i)->format('Y-m-d')] ?? 0),
            ]),
            'byMethod' => (clone $payments)->selectRaw('method, sum(amount) as total, count(*) as n')->groupBy('method')->get(),
            'byStatus' => (clone $all)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'bySource' => (clone $all)->selectRaw('source, count(*) as total')->groupBy('source')->pluck('total', 'source'),
            'byType' => $byType,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $rows = Reservation::with(['guest', 'room.roomType', 'payments'])
            ->whereDate('check_in_date', '<=', $to)->whereDate('check_out_date', '>', $from)
            ->orderBy('check_in_date')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Guest', 'Phone', 'Room', 'Room type', 'Check-in', 'Check-out', 'Nights', 'Guests', 'Status', 'Source', 'Total (KES)', 'Paid (KES)', 'Balance (KES)']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->reference, $r->guest->full_name, $r->guest->phone, $r->room->room_number, $r->room->roomType->name,
                    $r->check_in_date->toDateString(), $r->check_out_date->toDateString(), $r->nights(), $r->number_of_guests,
                    $r->statusLabel(), $r->sourceLabel(), $r->total_amount, $r->amountPaid(), $r->balance(),
                ]);
            }
            fclose($out);
        }, "vivet-reservations-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv']);
    }

    private function range(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($request->query('from', today()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('to', today()->endOfMonth()->toDateString()))->startOfDay();
        if ($from->diffInDays($to) > 366) {
            $to = $from->copy()->addDays(366);
        }

        return [$from, $to];
    }
}
