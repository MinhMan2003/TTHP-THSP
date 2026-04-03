<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class AuthPassword
{
    public static function rule(): Password
    {
        return Password::min(8)
            ->letters()
            ->mixedCase()
            ->numbers();
    }

    public static function description(): string
    {
        return __('ui.auth.reset_password.password_rules');
    }
}
