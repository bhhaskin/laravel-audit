<?php

declare(strict_types=1);

return [
    'enabled' => true,

    'events' => [
        'created' => true,
        'updated' => true,
        'deleted' => true,
        'restored' => true,
    ],

    'ignore' => [
        'updated_at',
    ],

    'meta' => [],

    'user_resolver' => \LaravelAudit\Support\Resolvers\AuthUserResolver::class,
];
