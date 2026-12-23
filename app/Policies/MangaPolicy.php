<?php

namespace App\Policies;

use App\Models\Manga;
use App\Models\User;

class MangaPolicy
{
    public function update(User $user, Manga $manga): bool
    {
        return $manga->user_id === $user->id;
    }

    public function delete(User $user, Manga $manga): bool
    {
        return $manga->user_id === $user->id;
    }
}
