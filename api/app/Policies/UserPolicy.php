<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function review(User $admin, User $target): bool
    {
        return $admin->role?->name === 'admin'
            && $target->role?->name !== 'admin'
            && $admin->id !== $target->id;
    }
}