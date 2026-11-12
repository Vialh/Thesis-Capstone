<?php

return [
    // Set only the addresses/CIDRs of the deployment's actual reverse proxies.
    'proxies' => array_values(array_filter(array_map(
        'trim', explode(',', (string) env('TRUSTED_PROXIES', ''))
    ), static fn ($proxy) => $proxy !== '' && $proxy !== '*')),
];
