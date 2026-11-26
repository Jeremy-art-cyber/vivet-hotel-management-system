<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * FICTIONAL demonstration data only (Proposal Section 3.10 / 3.12):
 * no real guest information. Safe to run on a fresh database.
 */
class DemoDataSeeder extends Seeder
{
    private array $first = ['Amani', 'Wanjiru', 'Kiprono', 'Achieng', 'Mwangi', 'Njeri', 'Otieno', 'Chebet', 'Kamau', 'Atieno', 'Mutua', 'Wambui', 'Cheruiyot', 'Akinyi', 'Kibet', 'Nyambura', 'Omondi', 'Jepkosgei', 'Maina', 'Adhiambo'];

    private array $last = ['Test', 'Demo', 'Sample', 'Example'];

    public function run(): void
    {
        if (Reservation::exists()) {
            return;
        }

        mt_srand(2026);
        $staff = User::where('role', 'staff')->first();
        $admin = User::where('role', 'admin')->first();

        $guests = collect($this->first)->map(fn ($f, $i) => Guest::create([
            'first_name' => $f,
            'last_name' => $this->last[$i % 4],
            'email' => strtolower($f).'.'.($i + 1).'@example.com',
            'phone' => '+254 700 '.str_pad((string) (100000 + $i * 731), 6, '0', STR_PAD_LEFT),
            'nationality' => 'Kenyan',
            'notes' => 'Fictional demo guest.',
        ]));

        $rooms = Room::with('roomType')->get();
        $methods = ['cash', 'mpesa', 'mpesa', 'card', 'bank_transfer'];

        foreach ($rooms as $room) {
            $day = today()->subDays(mt_rand(20, 30));
            while ($day->lt(today()->addDays(35))) {
                $day = $day->copy()->addDays(mt_rand(0, 4));
                $nights = mt_rand(1, 5);
                $in = $day->copy();
                $out = $day->copy()->addDays($nights);

                if ($out->lte(today())) {
                    $status = mt_rand(1, 12) === 1 ? 'cancelled' : 'checked_out';
                } elseif ($in->lte(today())) {
                    $status = $in->isToday() && mt_rand(0, 1) ? 'confirmed' : 'checked_in';
                } else {
                    $status = mt_rand(1, 5) === 1 ? 'pending' : 'confirmed';
                }

                $r = Reservation::create([
                    'guest_id' => $guests->random()->id,
                    'room_id' => $room->id,
                    'check_in_date' => $in,
                    'check_out_date' => $out,
                    'number_of_guests' => mt_rand(1, $room->roomType->max_occupancy),
                    'status' => $status,
                    'source' => ['website', 'walk_in', 'phone', 'email'][mt_rand(0, 3)],
                    'nightly_rate' => $room->roomType->base_rate,
                    'total_amount' => $room->roomType->base_rate * $nights,
                    'checked_in_at' => in_array($status, ['checked_in', 'checked_out']) ? $in->copy()->setTime(14, mt_rand(0, 59)) : null,
                    'checked_out_at' => $status === 'checked_out' ? $out->copy()->setTime(10, mt_rand(0, 59)) : null,
                    'cancelled_at' => $status === 'cancelled' ? $in->copy()->subDays(2) : null,
                    'created_by' => $status === 'pending' ? null : $staff?->id,
                    'created_at' => $in->copy()->subDays(mt_rand(1, 14)),
                ]);

                if (in_array($status, ['checked_out', 'checked_in', 'confirmed'])) {
                    $full = $status === 'checked_out' || mt_rand(0, 1);
                    $amount = $full ? $r->total_amount : round($r->total_amount * 0.5, -2);
                    if ($status !== 'confirmed' || mt_rand(0, 2) === 0) {
                        $method = $methods[mt_rand(0, 4)];
                        Payment::create([
                            'reservation_id' => $r->id,
                            'amount' => $amount,
                            'method' => $method,
                            'transaction_reference' => $method === 'cash' ? null : strtoupper(substr(md5((string) $r->id), 0, 10)),
                            'paid_at' => ($status === 'confirmed' ? $in->copy()->subDays(1) : $in->copy())->setTime(15, mt_rand(0, 59))->min(now()),
                            'received_by' => mt_rand(0, 3) ? $staff?->id : $admin?->id,
                        ]);
                    }
                }

                if ($status === 'checked_in') {
                    $room->update(['status' => 'occupied']);
                }

                $day = $out;
            }
        }

        // A couple of rooms in housekeeping states so the room board shows variety.
        Room::where('status', 'available')->inRandomOrder()->take(2)->update(['status' => 'cleaning']);
        Room::where('status', 'available')->inRandomOrder()->take(1)->update(['status' => 'maintenance', 'notes' => 'Demo: air-conditioning service']);
        // A room under maintenance should not hold future bookings in the demo.
        $maint = Room::where('status', 'maintenance')->pluck('id');
        Reservation::whereIn('room_id', $maint)->whereIn('status', ['pending', 'confirmed'])
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
