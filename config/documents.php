<?php

return [
    'tracking_prefix' => env('DOCUMENT_TRACKING_PREFIX', 'CORTES'),
    'qr_base_url' => env('DOCUMENT_QR_BASE_URL', env('APP_URL', 'http://localhost:8080')),
];
