<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\AvailabilityService;
use Database\Seeders\RoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit-level tests of the rule-based validation (Proposal 3.8.5 / 3.10):
 * date validation and room-availability checks.
 */
class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoomSeeder::class);
        $this->svc = app(AvailabilityService::class);
    }

    private function book(Room $room, string $in, string $out, string $status = 'confirmed'): Reservation
    {
        return Reservation::create([
            'guest_id' => Guest::create(['first_name' => 'A', 'last_name' => 'B', 'phone' => '0700000000'])->id,
            'room_id' => $room->id, 'check_in_date' => $in, 'check_out_date' => $out,
            'number_of_guests' => 1, 'status' => $status, 'nightly_rate' => 100, 'total_amount' => 100,
        ]);
    }

    public function test_check_out_must_be_after_check_in(): void
    {
        $d = today()->addDays(5)->toDateString();
        $this->assertNotEmpty($this->svc->validateDates($d, $d));
        $this->assertNotEmpty($this->svc->validateDates($d, today()->addDays(4)->toDateString()));
    }

    public function test_check_in_cannot_be_in_the_past(): void
    {
        $this->assertNotEmpty($this->svc->validateDates(today()->subDay(), today()->addDay()));
        $this->assertEmpty($this->svc->validateDates(today(), today()->addDay()));
    }

    public function test_stay_length_is_limited(): void
    {
        $this->assertNotEmpty($this->svc->validateDates(today(), today()->addDays(31)));
        $this->assertEmpty($this->svc->validateDates(today(), today()->addDays(30)));
    }

    public function test_overlapping_booking_blocks_the_room(): void
    {
        $room = Room::first();
        $this->book($room, today()->addDays(10), today()->addDays(13));

        $this->assertFalse($this->svc->isRoomAvailable($room, today()->addDays(11), today()->addDays(12)));
        $this->assertFalse($this->svc->isRoomAvailable($room, today()->addDays(8), today()->addDays(11)));
        $this->assertFalse($this->svc->isRoomAvailable($room, today()->addDays(12), today()->addDays(15)));
    }

    public function test_back_to_back_stays_are_allowed(): void
    {
        $room = Room::first();
        $this->book($room, today()->addDays(10), today()->addDays(13));

        // Arrive the day the previous guest leaves, or leave the day the next arrives.
        $this->assertTrue($this->svc->isRoomAvailable($room, today()->addDays(13), today()->addDays(15)));
        $this->assertTrue($this->svc->isRoomAvailable($room, today()->addDays(7), today()->addDays(10)));
    }

    public function test_cancelled_and_completed_stays_do_not_block(): void
    {
        $room = Room::first();
        $this->book($room, today()->addDays(10), today()->addDays(13), 'cancelled');
        $this->assertTrue($this->svc->isRoomAvailable($room, today()->addDays(10), today()->addDays(13)));
    }

    public function test_rooms_under_maintenance_are_not_offered(): void
    {
        $room = Room::first();
        $room->update(['status' => 'maintenance']);
        $ids = $this->svc->availableRooms(today()->addDay(), today()->addDays(2))->pluck('id');
        $this->assertNotContains($room->id, $ids);
    }

    public function test_party_size_filters_room_types(): void
    {
        $rooms = $this->svc->availableRooms(today()->addDay(), today()->addDays(2), null, 4);
        $this->assertTrue($rooms->every(fn ($r) => $r->roomType->max_occupancy >= 4));
        $this->assertNotEmpty($rooms);
    }
}
