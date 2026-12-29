<?php

declare(strict_types=1);

return [
    // Who ends HTTPS in front of Nginx: an address, several separated by commas, or "private_ranges" when it is in the
    // same Docker network. Laravel's TrustProxies looks for this name. Empty: nobody is trusted (ADR-021).
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
