<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Want to watch/read" note; removed once the series or manga is added (§13).
 *
 * @property int $id
 * @property int $user_id
 * @property string $content
 */
#[Fillable(['content'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    /**
     * Deletes the user's notes made redundant by adding $name: the note the form
     * came from, plus notes whose normalized text equals the name.
     * No "contains" matching: "something like Naruto" is not "Naruto".
     */
    public static function removeFor(User $user, string $name, int $fromNote): int
    {
        $normalized = Title::normalize($name);

        $ids = $user->notes()->get(['id', 'content'])
            ->filter(fn (self $note) => $note->id === $fromNote || Title::normalize($note->content) === $normalized)
            ->modelKeys();

        return $ids ? $user->notes()->whereKey($ids)->delete() : 0;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
