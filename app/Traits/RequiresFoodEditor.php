<?php

namespace App\Traits;

use App\Models\User;

trait RequiresFoodEditor
{
    public function bootRequiresFoodEditor(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(User::FOOD_EDITORS), 403);
    }
}
