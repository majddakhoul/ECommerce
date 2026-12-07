<?php

return [
    'webhook_token' => (string) env('ALERT_WEBHOOK_TOKEN', ''),
    'keep' => (int) env('ALERTS_KEEP', 100),
    'store_key' => 'ops:alerts:recent',
    'lock_key' => 'ops:alerts:lock',
    'lock_seconds' => 5,
    'field_limit' => 500,
];
