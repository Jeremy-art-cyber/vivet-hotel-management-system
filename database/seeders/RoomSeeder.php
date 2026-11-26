<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/**
 * The four room categories named in the proposal (Appendix II).
 * Rates, occupancy and room numbers are PLACEHOLDERS — the administrator
 * should replace them with Vivet Hotel's confirmed figures.
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Deluxe Room', 'sort_order' => 1, 'base_rate' => 6500, 'max_occupancy' => 2,
                'bed_configuration' => 'Double bed',
                'description' => 'A comfortable room with a calm atmosphere, suitable for guests looking to relax after a full day.',
                'amenities' => ['Private bathroom', 'Wi-Fi', 'Television', 'Work desk'],
                'rooms' => ['101', '102', '103', '104', '105', '106'], 'floor' => '1',
            ],
            [
                'name' => 'Executive Room', 'sort_order' => 2, 'base_rate' => 8500, 'max_occupancy' => 2,
                'bed_configuration' => 'King bed',
                'description' => 'A welcoming option for business or leisure stays, with space to settle in and make yourself at home.',
                'amenities' => ['Private bathroom', 'Wi-Fi', 'Television', 'Seating area', 'Work desk'],
                'rooms' => ['201', '202', '203', '204'], 'floor' => '2',
            ],
            [
                'name' => 'Family Room', 'sort_order' => 3, 'base_rate' => 11000, 'max_occupancy' => 4,
                'bed_configuration' => 'Double bed + two single beds',
                'description' => 'A room choice for guests travelling together. Contact the hotel to confirm occupancy and arrangements.',
                'amenities' => ['Private bathroom', 'Wi-Fi', 'Television', 'Extra space'],
                'rooms' => ['301', '302', '303'], 'floor' => '3',
            ],
            [
                'name' => 'Premium Suite', 'sort_order' => 4, 'base_rate' => 15000, 'max_occupancy' => 3,
                'bed_configuration' => 'King bed + sofa bed',
                'description' => 'An elevated room option for guests seeking an especially relaxing stay. Ask our team for details.',
                'amenities' => ['Private bathroom', 'Wi-Fi', 'Television', 'Lounge area', 'Work desk'],
                'rooms' => ['401', '402'], 'floor' => '4',
            ],
        ];

        foreach ($types as $t) {
            $rooms = $t['rooms'];
            $floor = $t['floor'];
            unset($t['rooms'], $t['floor']);

            $type = RoomType::updateOrCreate(['name' => $t['name']], $t + ['is_active' => true]);

            foreach ($rooms as $no) {
                Room::firstOrCreate(['room_number' => $no], ['room_type_id' => $type->id, 'floor' => $floor, 'status' => 'available']);
            }
        }
    }
}
