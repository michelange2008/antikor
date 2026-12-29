<?php

namespace App\Traits;

trait RequiresIntranet
{
    public function bootRequiresIntranet(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(\App\Models\User::INTRANET_ROLES), 403);
    }

    protected function requireAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('antikor'), 403);
    }
}
