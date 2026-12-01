<?php

use App\Enums\BrandColor;

return [
    /*
    |--------------------------------------------------------------------------
    | Brand Colors Configuration (Single Source of Truth)
    |--------------------------------------------------------------------------
    |
    | Defines the core visual identity colors for the Hairline brand.
    | Sourced directly from App\Enums\BrandColor.
    |
    */

    'primary' => BrandColor::Primary->value,

    /*
    |--------------------------------------------------------------------------
    | Canonical Production Origin
    |--------------------------------------------------------------------------
    |
    | Authoritative scheme + host used for canonical links, Open Graph URLs,
    | and JSON-LD structured data regardless of incoming request host.
    |
    */

    'canonical_url' => rtrim((string) env('SEO_CANONICAL_URL', 'https://hairline.sa'), '/'),
];
