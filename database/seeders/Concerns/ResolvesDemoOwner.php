<?php

namespace Database\Seeders\Concerns;

use App\Models\User;

trait ResolvesDemoOwner
{
    /**
     * The account that owns the seeded demo data: the ADMIN_EMAIL account when it
     * exists, otherwise the oldest user. Null when there is no user at all.
     */
    protected function demoOwner(): ?User
    {
        $adminEmail = env('ADMIN_EMAIL');

        if ($adminEmail && ($admin = User::where('email', $adminEmail)->first())) {
            return $admin;
        }

        return User::orderBy('id')->first();
    }
}
