<?php

use Symfony\Component\HttpFoundation\IpUtils;

return [
    /*
     * Addresses that can read the metrics, the other options keep the package defaults.
     */
    'allowed_ips' => IpUtils::PRIVATE_RANGES,
];
