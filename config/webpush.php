<?php

return [
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@jastipkuy.sambunginyuk.my.id'),
        'public_key' => env('VAPID_PUBLIC_KEY', 'BO7lCLkWUj6Mb7kdLDSw6ne6_NTLtFOC6I_xg39mgvFMBQVgbWhuN1bOTq0HT046snbXiPno96eRcS3WC5VVaIE'),
        'private_key' => env('VAPID_PRIVATE_KEY', 'icQ6r3Y44w0GoCdTLIwSOQxVcYR0JOF66CJ9dex-i34'),
    ],
    'defaults' => [
        'icon' => '/images/icons/icon-192x192.png',
        'badge' => '/images/icons/icon-192x192.png',
        'vibrate' => [100, 50, 100],
    ],
];

