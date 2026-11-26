<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integration + security tests: authentication, role-based access,
 * reservations, check-in/check-out and payments working together.
 */
class StaffOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoomSeeder::class);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@t.test', 'password' => 'Secret123', 'role' => 'admin']);
        $this->staff = User::create(['name' => 'Staff', 'email' => 's@t.test', 'password' => 'Secret123', 'role' => 'staff']);
    }

    private function newBooking(array $over = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->staff)->post('/staff/reservations', array_merge([
            'guest_mode' => 'new',
            'guest' => ['first_name' => 'Peter', 'last_name' => 'Otieno', 'phone' => '0711000111'],
            'room_id' => Room::where('room_number', '101')->value('id'),
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'number_of_guests' => 2, 'source' => 'walk_in', 'status' => 'confirmed',
        ], $over));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/staff')->assertRedirect('/login');
        $this->get('/admin/reports')->assertRedirect('/login');
    }

    public function test_login_with_valid_and_invalid_credentials(): void
    {
        $this->post('/login', ['email' => 's@t.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 's@t.test', 'password' => 'Secret123'])->assertRedirect('/staff');
        $this->assertAuthenticatedAs($this->staff);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $this->staff->update(['is_active' => false]);
        $this->post('/login', ['email' => 's@t.test', 'password' => 'Secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_cannot_access_admin_functions(): void
    {
        $this->actingAs($this->staff)->get('/admin/reports')->assertForbidden();
        $this->actingAs($this->staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($this->staff)->get('/admin/room-types')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/reports')->assertOk();
    }

    public function test_all_staff_pages_load(): void
    {
        foreach (['/staff', '/staff/front-desk', '/staff/reservations', '/staff/reservations/create', '/staff/availability', '/staff/guests', '/staff/rooms', '/staff/payments'] as $url) {
            $this->actingAs($this->staff)->get($url)->assertOk();
        }
        foreach (['/admin/users', '/admin/room-types', '/admin/rooms', '/admin/reports', '/admin/reports/export'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_staff_creates_reservation_with_new_guest(): void
    {
        $this->newBooking()->assertRedirect();
        $r = Reservation::firstOrFail();
        $this->assertSame('confirmed', $r->status);
        $this->assertEquals(13000, (float) $r->total_amount); // 2 nights × 6,500 seeded rate
        $this->assertSame('Peter', $r->guest->first_name);
        $this->assertSame($this->staff->id, $r->created_by);
    }

    public function test_double_booking_is_prevented(): void
    {
        $this->newBooking();
        $this->newBooking(['guest' => ['first_name' => 'Second', 'last_name' => 'Guest', 'phone' => '0722000222']])
            ->assertSessionHasErrors('room_id');
        $this->assertSame(1, Reservation::count());
    }

    public function test_full_stay_lifecycle(): void
    {
        $this->newBooking();
        $r = Reservation::firstOrFail();

        $this->post("/staff/reservations/{$r->id}/check-in", ['id_number' => '12345678'])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('checked_in', $r->status);
        $this->assertSame('occupied', $r->room->status);
        $this->assertSame('12345678', $r->guest->id_number);

        // Cannot pay more than the balance.
        $this->post("/staff/reservations/{$r->id}/payments", ['amount' => 20000, 'method' => 'cash'])->assertSessionHasErrors('amount');
        // M-Pesa needs a reference.
        $this->post("/staff/reservations/{$r->id}/payments", ['amount' => 5000, 'method' => 'mpesa'])->assertSessionHasErrors('transaction_reference');
        $this->post("/staff/reservations/{$r->id}/payments", ['amount' => 5000, 'method' => 'mpesa', 'transaction_reference' => 'QWE123RTY'])->assertSessionHasNoErrors();
        $this->assertEquals(8000, $r->fresh()->balance());

        // Check-out is held while a balance is outstanding.
        $this->post("/staff/reservations/{$r->id}/check-out")->assertSessionHas('error');
        $this->assertSame('checked_in', $r->fresh()->status);

        $this->post("/staff/reservations/{$r->id}/payments", ['amount' => 8000, 'method' => 'cash']);
        $this->post("/staff/reservations/{$r->id}/check-out")->assertSessionHas('success');
        $r->refresh();
        $this->assertSame('checked_out', $r->status);
        $this->assertSame('cleaning', $r->room->status);
        $this->assertSame(2, Payment::count());
        $this->get("/staff/reservations/{$r->id}/bill")->assertOk()->assertSee($r->reference);
    }

    public function test_future_reservation_cannot_be_checked_in_early(): void
    {
        $this->newBooking(['check_in_date' => today()->addDays(3)->toDateString(), 'check_out_date' => today()->addDays(4)->toDateString()]);
        $r = Reservation::firstOrFail();
        $this->post("/staff/reservations/{$r->id}/check-in")->assertSessionHasErrors('status');
    }

    public function test_cancelling_releases_the_room(): void
    {
        $this->newBooking();
        $r = Reservation::firstOrFail();
        $this->post("/staff/reservations/{$r->id}/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled', $r->fresh()->status);
        $this->assertEquals(0, $r->fresh()->balance());
        $this->newBooking(['guest' => ['first_name' => 'Next', 'last_name' => 'Guest', 'phone' => '0733000333']])->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'name' => 'Admin', 'email' => 'a@t.test', 'role' => 'admin', 'is_active' => '0',
        ])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_guest_with_history_cannot_be_deleted(): void
    {
        $this->newBooking();
        $guest = Guest::firstOrFail();
        $this->actingAs($this->staff)->delete("/staff/guests/{$guest->id}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/staff/guests/{$guest->id}")->assertSessionHas('error');
        $this->assertModelExists($guest);
    }
}
