<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed            → accounts + rooms (clean start)
     * php artisan db:seed --class=DemoDataSeeder → adds fictional guests/bookings for testing
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@vivethotel.test'], [
            'name' => 'System Administrator',
            'password' => 'Admin@2026',
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'reception@vivethotel.test'], [
            'name' => 'Front Desk Staff',
            'password' => 'Staff@2026',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->call(RoomSeeder::class);

        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
