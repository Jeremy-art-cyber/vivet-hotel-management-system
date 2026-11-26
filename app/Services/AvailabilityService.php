<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rule-based room-availability checks (Proposal Section 3.8.5).
 *
 * A room is available for [check-in, check-out) when:
 *   1. it is not under maintenance, and
 *   2. no pending / confirmed / checked-in reservation overlaps those dates.
 * Two stays overlap when existing.check_in < new.check_out AND existing.check_out > new.check_in,
 * so a guest may check in on the same day another guest checks out.
 */
class AvailabilityService
{
    public const MAX_NIGHTS = 30;

    /**
     * Validate a date range. Returns a list of human-readable errors (empty = valid).
     */
    public function validateDates($checkIn, $checkOut, bool $allowPast = false): array
    {
        $errors = [];
        try {
            $in = Carbon::parse($checkIn)->startOfDay();
            $out = Carbon::parse($checkOut)->startOfDay();
        } catch (\Throwable) {
            return ['Please provide valid check-in and check-out dates.'];
        }

        if (! $allowPast && $in->lt(today())) {
            $errors[] = 'Check-in date cannot be in the past.';
        }
        if ($out->lte($in)) {
            $errors[] = 'Check-out date must be after the check-in date.';
        } elseif ($in->diffInDays($out) > self::MAX_NIGHTS) {
            $errors[] = 'A single reservation can cover at most '.self::MAX_NIGHTS.' nights.';
        }
        if ($in->gt(today()->addYear())) {
            $errors[] = 'Reservations can be made up to one year in advance.';
        }

        return $errors;
    }

    public function isRoomAvailable(Room $room, $checkIn, $checkOut, ?int $ignoreReservationId = null): bool
    {
        if ($room->status === 'maintenance') {
            return false;
        }

        return ! Reservation::query()
            ->where('room_id', $room->id)
            ->blocking()
            ->overlapping($this->date($checkIn), $this->date($checkOut))
            ->when($ignoreReservationId, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->exists();
    }

    /** Rooms free for the whole range, optionally filtered by type and party size. */
    public function availableRooms($checkIn, $checkOut, ?int $roomTypeId = null, int $guests = 1, ?int $ignoreReservationId = null): Collection
    {
        $busy = Reservation::query()
            ->blocking()
            ->overlapping($this->date($checkIn), $this->date($checkOut))
            ->when($ignoreReservationId, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->pluck('room_id');

        return Room::query()
            ->with('roomType')
            ->where('status', '!=', 'maintenance')
            ->whereNotIn('id', $busy)
            ->whereHas('roomType', fn ($q) => $q->where('is_active', true)->where('max_occupancy', '>=', $guests))
            ->when($roomTypeId, fn ($q) => $q->where('room_type_id', $roomTypeId))
            ->orderBy('room_number')
            ->get();
    }

    /** Summary per room type for the public website. */
    public function roomTypeSummary($checkIn, $checkOut, int $guests = 1): Collection
    {
        $free = $this->availableRooms($checkIn, $checkOut, null, $guests)->groupBy('room_type_id');
        $nights = $this->date($checkIn)->diffInDays($this->date($checkOut));

        return RoomType::where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn (RoomType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'max_occupancy' => $t->max_occupancy,
                'fits_party' => $t->max_occupancy >= $guests,
                'available_rooms' => $free->get($t->id)?->count() ?? 0,
                'nightly_rate' => (float) $t->base_rate,
                'estimated_total' => round((float) $t->base_rate * $nights, 2),
                'nights' => (int) $nights,
                'image' => $t->imageUrl(),
            ]);
    }

    /**
     * Occupancy grid for the staff availability calendar:
     * [room_id => [Y-m-d => reservation|null]] over $days days from $start.
     */
    public function occupancyGrid(CarbonInterface $start, int $days): array
    {
        $end = $start->copy()->addDays($days);
        $reservations = Reservation::with('guest')->blocking()
            ->overlapping($start, $end)->get()->groupBy('room_id');

        $grid = [];
        foreach (Room::pluck('id') as $roomId) {
            for ($i = 0; $i < $days; $i++) {
                $day = $start->copy()->addDays($i);
                $grid[$roomId][$day->toDateString()] = optional($reservations->get($roomId))
                    ?->first(fn ($r) => $r->check_in_date->lte($day) && $r->check_out_date->gt($day));
            }
        }

        return $grid;
    }

    private function date($value): Carbon
    {
        return $value instanceof CarbonInterface ? Carbon::instance($value)->startOfDay() : Carbon::parse($value)->startOfDay();
    }
}
