<?php

return [
    'host' => env('QZ_TRAY_HOST', 'localhost'),
    'port' => (int) env('QZ_TRAY_PORT', 8181),
    'ssl' => filter_var(env('QZ_TRAY_SSL', false), FILTER_VALIDATE_BOOLEAN),

    'printer' => env('QZ_PRINTER_NAME', 'KP-IMBO'),
    'width' => env('QZ_PRINTER_WIDTH', '58mm'),
    'certificate' => env('QZ_CERTIFICATE_PATH', storage_path('app/private/qz/digital-certificate.txt')),
    'private_key' => env('QZ_PRIVATE_KEY_PATH', storage_path('app/private/qz/private-key.pem')),
];
