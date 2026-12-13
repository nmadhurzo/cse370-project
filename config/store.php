<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storefront tagline
    |--------------------------------------------------------------------------
    |
    | Shown under the store name. The Bangla line reads "Pure organic,
    | straight from the farm".
    |
    */

    'tagline' => 'From Bangladeshi farms to your home',
    'tagline_bn' => 'খাঁটি অর্গানিক, সরাসরি খামার থেকে',

    /*
    |--------------------------------------------------------------------------
    | Category visuals
    |--------------------------------------------------------------------------
    |
    | Placeholder artwork used until real product photos are uploaded:
    | an emoji and a background tint per category slug.
    |
    */

    'category_styles' => [
        'vegetables' => ['emoji' => '🥬', 'tint' => '#e6f2dc'],
        'fruits' => ['emoji' => '🥭', 'tint' => '#fff0d6'],
        'rice-grains-dal' => ['emoji' => '🌾', 'tint' => '#f5eed8'],
        'honey-gur' => ['emoji' => '🍯', 'tint' => '#fdefd0'],
        'spices' => ['emoji' => '🌶️', 'tint' => '#fde4dc'],
        'dairy-eggs' => ['emoji' => '🥚', 'tint' => '#edf1f6'],
        'oils' => ['emoji' => '🫒', 'tint' => '#ecf2dc'],
    ],

    'default_style' => ['emoji' => '🌿', 'tint' => '#e9f2e4'],

    /*
    |--------------------------------------------------------------------------
    | Product emoji by keyword
    |--------------------------------------------------------------------------
    |
    | The first keyword found in a product's name picks its placeholder
    | emoji; otherwise the category emoji is used. Order matters: put
    | keywords that should win first ("Litchi Flower Honey" is honey,
    | "Honey Queen Pineapple" is a pineapple).
    |
    */

    'product_emoji' => [
        'pineapple' => '🍍',
        'honey' => '🍯',
        'mango' => '🥭',
        'tomato' => '🍅',
        'potato' => '🥔',
        'brinjal' => '🍆',
        'gourd' => '🥒',
        'shak' => '🥬',
        'chili' => '🌶️',
        'litchi' => '🍒',
        'banana' => '🍌',
        'guava' => '🍐',
        'rice' => '🍚',
        'dal' => '🫘',
        'turmeric' => '🫚',
        'cumin' => '🫙',
        'egg' => '🥚',
        'ghee' => '🧈',
        'milk' => '🥛',
        'coconut' => '🥥',
    ],

    /*
    | Hours a customer has to finish a bKash/Nagad payment. After that the
    | order is cancelled and its stock goes back on sale
    | (`php artisan orders:cancel-unpaid`, run hourly by the scheduler).
    */
    'unpaid_online_order_hours' => (int) env('UNPAID_ONLINE_ORDER_HOURS', 24),

];
