<?php

return [
    /*
    | Hotel details shown on the website, bills and receipts. These have NOT
    | been verified yet (Proposal Section 1.9 / Appendix II) — set them in .env
    | once Vivet Hotel confirms them. Empty values show a "to be confirmed" note.
    */
    'name' => env('HOTEL_NAME', 'Vivet Hotel'),
    'tagline' => 'A little more special. A lot more welcoming.',
    'location' => env('HOTEL_LOCATION', 'Nakuru County, Kenya'),
    'address' => env('HOTEL_ADDRESS'),
    'phone' => env('HOTEL_PHONE'),
    'email' => env('HOTEL_EMAIL'),
    'map_embed_url' => env('HOTEL_MAP_EMBED_URL'),

    /*
    | Nightly rates are entered by the administrator. Keep this false until
    | management approves publishing rates on the public website.
    */
    'show_public_rates' => env('HOTEL_SHOW_PUBLIC_RATES', false),

    'currency' => 'KES',
];
