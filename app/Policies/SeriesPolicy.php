<?php

namespace App\Policies;

use App\Models\Series;
use App\Models\User;

class SeriesPolicy
{
    /** Owner only for now; phase 4 opens public series to accepted friends (§10.6). */
    public function view(User $user, Series $series): bool
    {
        return $series->user_id === $user->id;
    }

    public function update(User $user, Series $series): bool
    {
        return $series->user_id === $user->id;
    }

    public function delete(User $user, Series $series): bool
    {
        return $series->user_id === $user->id;
    }
}
