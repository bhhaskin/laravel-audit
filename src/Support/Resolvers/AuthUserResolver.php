<?php

declare(strict_types=1);

namespace LaravelAudit\Support\Resolvers;

use Illuminate\Contracts\Auth\Authenticatable;

class AuthUserResolver
{
    public function __invoke(): ?Authenticatable
    {
        if (!function_exists('auth')) {
            return null;
        }

        $auth = auth();

        return $auth->check() ? $auth->user() : null;
    }
}
