<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reservation processing: create, update, confirm, cancel, check-in, check-out.
 * Every booking passes date and availability validation before it is saved,
 * inside a transaction that locks the room row to prevent double booking.
 */
class ReservationService
{
    public function __construct(private AvailabilityService $availability) {}

    public function create(Guest $guest, Room $room, array $data, ?User $by = null, bool $allowPast = false): Reservation
    {
        return DB::transaction(function () use ($guest, $room, $data, $by, $allowPast) {
            $room = Room::with('roomType')->lockForUpdate()->findOrFail($room->id);
            $this->guard($room, $data, null, $allowPast);

            $nights = Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
            $rate = (float) $room->roomType->base_rate;

            return Reservation::create([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'number_of_guests' => (int) ($data['number_of_guests'] ?? 1),
                'status' => $data['status'] ?? 'confirmed',
                'source' => $data['source'] ?? 'walk_in',
                'nightly_rate' => $rate,
                'total_amount' => round($rate * $nights, 2),
                'special_requests' => $data['special_requests'] ?? null,
                'created_by' => $by?->id,
            ]);
        });
    }

    public function update(Reservation $reservation, Room $room, array $data): Reservation
    {
        if (! $reservation->isEditable()) {
            throw ValidationException::withMessages(['status' => 'Only pending or confirmed reservations can be edited.']);
        }

        return DB::transaction(function () use ($reservation, $room, $data) {
            $room = Room::with('roomType')->lockForUpdate()->findOrFail($room->id);
            $this->guard($room, $data, $reservation->id, true);

            $nights = Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
            $rate = $room->id === $reservation->room_id ? (float) $reservation->nightly_rate : (float) $room->roomType->base_rate;

            $reservation->update([
                'room_id' => $room->id,
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'number_of_guests' => (int) $data['number_of_guests'],
                'special_requests' => $data['special_requests'] ?? null,
                'source' => $data['source'] ?? $reservation->source,
                'nightly_rate' => $rate,
                'total_amount' => round($rate * $nights, 2),
            ]);

            return $reservation->fresh();
        });
    }

    public function confirm(Reservation $r): void
    {
        $this->expect($r, ['pending'], 'Only pending reservations can be confirmed.');
        $r->update(['status' => 'confirmed']);
    }

    public function cancel(Reservation $r): void
    {
        $this->expect($r, ['pending', 'confirmed'], 'Only pending or confirmed reservations can be cancelled.');
        $r->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }

    public function checkIn(Reservation $r, ?string $idNumber = null): void
    {
        $this->expect($r, ['confirmed'], 'Only confirmed reservations can be checked in.');
        if ($r->check_in_date->gt(today())) {
            throw ValidationException::withMessages(['status' => 'This reservation starts on '.$r->check_in_date->format('d M Y').'; it cannot be checked in early.']);
        }
        if ($r->room->status === 'maintenance') {
            throw ValidationException::withMessages(['status' => 'Room '.$r->room->room_number.' is under maintenance. Move the reservation to another room first.']);
        }

        DB::transaction(function () use ($r, $idNumber) {
            if ($idNumber) {
                $r->guest->update(['id_number' => $idNumber]);
            }
            $r->update(['status' => 'checked_in', 'checked_in_at' => now()]);
            $r->room->update(['status' => 'occupied']);
        });
    }

    public function checkOut(Reservation $r): void
    {
        $this->expect($r, ['checked_in'], 'Only checked-in guests can be checked out.');

        DB::transaction(function () use ($r) {
            $r->update(['status' => 'checked_out', 'checked_out_at' => now()]);
            $r->room->update(['status' => 'cleaning']);
        });
    }

    private function guard(Room $room, array $data, ?int $ignoreId, bool $allowPast): void
    {
        $errors = $this->availability->validateDates($data['check_in_date'], $data['check_out_date'], $allowPast);
        if ($errors) {
            throw ValidationException::withMessages(['check_out_date' => $errors]);
        }
        if ((int) ($data['number_of_guests'] ?? 1) > $room->roomType->max_occupancy) {
            throw ValidationException::withMessages(['number_of_guests' => "{$room->roomType->name} rooms hold up to {$room->roomType->max_occupancy} guests."]);
        }
        if (! $this->availability->isRoomAvailable($room, $data['check_in_date'], $data['check_out_date'], $ignoreId)) {
            throw ValidationException::withMessages(['room_id' => "Room {$room->room_number} is not available for the selected dates."]);
        }
    }

    private function expect(Reservation $r, array $statuses, string $message): void
    {
        if (! in_array($r->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
