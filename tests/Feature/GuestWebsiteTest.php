<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\RoomType;
use Database\Seeders\RoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Black-box tests of the guest-facing website (view rooms, submit a request). */
class GuestWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoomSeeder::class);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com', 'phone' => '+254 712 345678',
            'check_in_date' => today()->addDays(5)->toDateString(), 'check_out_date' => today()->addDays(7)->toDateString(),
            'number_of_guests' => 2, 'room_type_id' => RoomType::where('name', 'Deluxe Room')->value('id'), 'consent' => '1',
        ], $over);
    }

    public function test_home_page_lists_room_types(): void
    {
        $this->get('/')->assertOk()->assertSee('Deluxe Room')->assertSee('Premium Suite')->assertSee('Ask About Availability');
    }

    public function test_availability_endpoint_reports_free_rooms_without_rates_by_default(): void
    {
        $res = $this->getJson('/api/availability?'.http_build_query([
            'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(3)->toDateString(), 'guests' => 2,
        ]))->assertOk();

        $deluxe = collect($res->json('room_types'))->firstWhere('name', 'Deluxe Room');
        $this->assertSame(6, $deluxe['available_rooms']);
        $this->assertArrayNotHasKey('nightly_rate', $deluxe);
    }

    public function test_availability_rejects_invalid_dates(): void
    {
        $this->getJson('/api/availability?check_in='.today()->addDays(3)->toDateString().'&check_out='.today()->addDay()->toDateString().'&guests=2')
            ->assertStatus(422);
    }

    public function test_reservation_request_is_saved_as_pending(): void
    {
        $res = $this->postJson('/reservation-request', $this->payload())->assertCreated();

        $r = Reservation::where('reference', $res->json('reference'))->firstOrFail();
        $this->assertSame('pending', $r->status);
        $this->assertSame('website', $r->source);
        $this->assertSame('Deluxe Room', $r->room->roomType->name);
        $this->assertEquals(2, $r->nights());
        $this->assertSame('Jane', $r->guest->first_name);
    }

    public function test_request_requires_consent_and_valid_details(): void
    {
        $this->postJson('/reservation-request', $this->payload(['consent' => null, 'email' => 'nope', 'phone' => 'abc']))
            ->assertStatus(422)->assertJsonValidationErrors(['consent', 'email', 'phone']);
    }

    public function test_request_fails_when_room_type_is_fully_booked(): void
    {
        $suite = RoomType::where('name', 'Premium Suite')->first(); // 2 rooms seeded
        $this->postJson('/reservation-request', $this->payload(['room_type_id' => $suite->id]))->assertCreated();
        $this->postJson('/reservation-request', $this->payload(['room_type_id' => $suite->id, 'email' => 'b@example.com']))->assertCreated();
        $this->postJson('/reservation-request', $this->payload(['room_type_id' => $suite->id, 'email' => 'c@example.com']))
            ->assertStatus(422)->assertJsonValidationErrors('room_type_id');
    }

    public function test_party_larger_than_room_capacity_is_rejected(): void
    {
        $this->postJson('/reservation-request', $this->payload(['number_of_guests' => 4]))
            ->assertStatus(422);
    }
}
