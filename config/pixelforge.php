<?php

return [
    'url' => env('PIXELFORGE_URL', 'https://pixelforge.promptedit.dev/v1'),
    'key' => env('PIXELFORGE_API_KEY'),
    'webhook_secret' => env('PIXELFORGE_WEBHOOK_SECRET'),
    // Explicitly selected, synthetic assessment examples only; never expose all users' history.
    'demo_ids' => array_values(array_filter(explode(',', env('PIXELFORGE_DEMO_GENERATION_IDS', '')))),
];
