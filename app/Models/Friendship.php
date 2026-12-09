<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One row per pair of users; accepted_at null = pending request (§7.3).
 * Declining, cancelling and unfriending all delete the row.
 *
 * @property int $id
 * @property int $requester_id
 * @property int $addressee_id
 * @property Carbon|null $accepted_at
 */
#[Fillable(['requester_id', 'addressee_id', 'accepted_at'])]
class Friendship extends Model
{
    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /** @return BelongsTo<User, $this> */
    public function addressee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'addressee_id');
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->requester_id, $this->addressee_id], true);
    }

    /** The row between two users, in either direction. */
    public static function between(User $a, User $b): ?self
    {
        return self::query()
            ->where(fn ($q) => $q->where('requester_id', $a->id)->where('addressee_id', $b->id))
            ->orWhere(fn ($q) => $q->where('requester_id', $b->id)->where('addressee_id', $a->id))
            ->first();
    }
}
