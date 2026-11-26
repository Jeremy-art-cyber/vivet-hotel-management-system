<?php

if (! function_exists('kes')) {
    /** Format an amount in Kenya Shillings. */
    function kes($amount, int $decimals = 0): string
    {
        return 'KES '.number_format((float) $amount, $decimals);
    }
}

if (! function_exists('site_image')) {
    function site_image(string $slot, ?string $fallback = null, int $width = 1600): string
    {
        return \App\Support\SiteImages::url($slot, $fallback, $width);
    }
}

if (! function_exists('site_bg')) {
    function site_bg(string $slot, int $width = 1600): string
    {
        return \App\Support\SiteImages::css($slot, $width);
    }
}

if (! function_exists('site_fallback')) {
    function site_fallback(string $slot, int $width = 1600): string
    {
        return \App\Support\SiteImages::fallback($slot, $width);
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status, ?string $label = null): string
    {
        $label ??= ucwords(str_replace('_', ' ', $status));

        return '<span class="badge badge-'.e($status).'">'.e($label).'</span>';
    }
}
