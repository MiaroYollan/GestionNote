<?php
declare(strict_types=1);

namespace App\Middleware;

final class StaffMiddleware extends RoleMiddleware
{
    protected function roles(): array
    {
        return ['admin', 'professeur'];
    }
}