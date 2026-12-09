<?php

namespace App\Policies;

use App\Models\Friendship;
use App\Models\User;

class FriendshipPolicy
{
    /** Only who received the request accepts it. */
    public function update(User $user, Friendship $friendship): bool
    {
        return $friendship->addressee_id === $user->id && $friendship->accepted_at === null;
    }

    /** Decline, cancel or unfriend: either side. */
    public function delete(User $user, Friendship $friendship): bool
    {
        return $friendship->involves($user);
    }
}
