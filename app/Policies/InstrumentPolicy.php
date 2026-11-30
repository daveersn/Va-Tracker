<?php

namespace App\Policies;

use App\Models\Instrument;
use App\Models\User;

class InstrumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Instrument $instrument): bool
    {
        return $user->is_admin;
    }

    public function updateQuote(User $user, Instrument $instrument): bool
    {
        return true;
    }

    public function delete(User $user, Instrument $instrument): bool
    {
        return $user->is_admin;
    }
}
