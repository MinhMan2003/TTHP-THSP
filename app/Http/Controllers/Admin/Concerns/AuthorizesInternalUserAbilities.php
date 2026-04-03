<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\User;

trait AuthorizesInternalUserAbilities
{
    protected function requireInternalUserAbility(string $ability): User
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
            && method_exists($user, $ability)
            && $user->{$ability}(),
            403
        );

        return $user;
    }
}
