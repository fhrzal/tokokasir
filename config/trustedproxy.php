<?php

return [
    'proxies' => env('TRUST_LOOPBACK_PROXY', false) ? ['127.0.0.1', '::1'] : [],
];
