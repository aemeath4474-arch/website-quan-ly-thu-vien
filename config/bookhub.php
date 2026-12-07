<?php

return [
    // Keep the existing business rule by default; administrators may tune it per deployment.
    'late_fee_per_day_per_copy' => (int) env('BOOKHUB_LATE_FEE_PER_DAY', 5000),
    'shipping_enabled' => (bool) env('BOOKHUB_SHIPPING_ENABLED', true),
];
