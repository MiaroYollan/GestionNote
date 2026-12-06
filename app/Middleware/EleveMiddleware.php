<?php
declare(strict_types=1);

namespace App\Middleware;

final class EleveMiddleware extends RoleMiddleware
{
    protected function roles(): array
    {
        return ['eleve'];
    }
}