<?php

namespace App\Support;

/**
 * Named image slots for the guest website.
 *
 * Drop a real Vivet Hotel photo into public/images/site/ using the slot name
 * (e.g. public/images/site/hero.jpg) and it replaces the illustrative stock
 * placeholder automatically. Supported: .jpg .jpeg .png .webp
 */
class SiteImages
{
    private const U = 'https://images.unsplash.com/';

    /** slot => [placeholder URL, description shown in admin + README] */
    public const SLOTS = [
        'hero' => ['photo-1566073771259-6a8506099945', 'Hotel exterior / main building (wide, landscape)'],
        'brand-floral' => ['photo-1522383225653-ed111181a951', 'Flowers or garden detail for the logo panel'],
        'room-deluxe-room' => ['photo-1505693416388-ac5ce068fe85', 'Deluxe Room — bed and full room view'],
        'room-executive-room' => ['photo-1520250497591-112f2f40a3f4', 'Executive Room — room with desk/seating'],
        'room-family-room' => ['photo-1590490360182-c33d57733427', 'Family Room — showing multiple beds'],
        'room-premium-suite' => ['photo-1582719478250-c89cae4dc85b', 'Premium Suite — widest suite view'],
        'space-reception' => ['photo-1564501049412-61c2a3083791', 'Reception / front desk'],
        'space-restaurant' => ['photo-1517248135467-4c7edcad34c4', 'Restaurant dining area'],
        'space-pool' => ['photo-1540541338287-41700207dee6', 'Swimming pool'],
        'space-bar' => ['photo-1514933651103-005eec06c04b', 'Bar lounge'],
        'breakfast' => ['photo-1533089860892-a7c6f0a88666', 'Breakfast table / morning service'],
        'room-detail' => ['photo-1584132967334-10e028bd69f7', 'Room detail — towels, bedside, amenities'],
        'evening' => ['photo-1571896349842-33c89424de2d', 'Hotel at dusk / night lighting'],
        'garden' => ['photo-1600210492486-724fe5c67fb0', 'Garden, terrace or outdoor seating'],
        'dish-1' => ['photo-1544025162-d76694265947', 'Signature dish 1 (close-up)'],
        'dish-2' => ['photo-1547592180-85f173990554', 'Signature dish 2 (close-up)'],
        'dish-3' => ['photo-1555939594-58d7cb561ad1', 'Signature dish 3 (close-up)'],
        'dish-4' => ['photo-1563805042-7684c019e1cb', 'Dessert or drink (close-up)'],
    ];

    /**
     * Known-good placeholder IDs (taken from the original Vivet front-end file),
     * layered underneath newer placeholders in case one fails to load.
     */
    private const SAFE = [
        'room-family-room' => 'photo-1505693416388-ac5ce068fe85',
        'room-premium-suite' => 'photo-1551882547-ff40c63fe5fa',
        'space-reception' => 'photo-1551882547-ff40c63fe5fa',
        'breakfast' => 'photo-1414235077428-338989a2e8c0',
        'room-detail' => 'photo-1520250497591-112f2f40a3f4',
        'evening' => 'photo-1514933651103-005eec06c04b',
    ];

    /** Safe fallback URL for a slot (never a local file). */
    public static function fallback(string $slot, int $width = 1600): string
    {
        $id = self::SAFE[$slot] ?? (self::SLOTS[$slot][0] ?? self::SLOTS['hero'][0]);

        return self::U.$id."?auto=format&fit=crop&w={$width}&q=80";
    }

    /** CSS background-image value with a fallback layer underneath. */
    public static function css(string $slot, int $width = 1600): string
    {
        $main = self::url($slot, null, $width);
        $safe = self::fallback($slot, $width);

        return $main === $safe ? "url('{$main}')" : "url('{$main}'), url('{$safe}')";
    }

    public static function url(string $slot, ?string $fallbackSlot = null, int $width = 1600): string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $rel = "images/site/{$slot}.{$ext}";
            if (file_exists(public_path($rel))) {
                return asset($rel).'?v='.filemtime(public_path($rel));
            }
        }

        $key = isset(self::SLOTS[$slot]) ? $slot : ($fallbackSlot ?? 'hero');

        return self::U.self::SLOTS[$key][0]."?auto=format&fit=crop&w={$width}&q=80";
    }

    public static function isLocal(string $slot): bool
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists(public_path("images/site/{$slot}.{$ext}"))) {
                return true;
            }
        }

        return false;
    }
}
