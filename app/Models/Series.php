<?php

namespace App\Models;

use Database\Factories\SeriesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * One user's tracking of a catalog title: progress, rating and comment are personal.
 *
 * @property int $id
 * @property int $user_id
 * @property int $title_id
 * @property string|null $stream
 * @property int $season
 * @property int $episode
 * @property string|null $cover
 * @property int|null $rating
 * @property string|null $comment
 * @property bool $is_public
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $cover_url
 */
#[Fillable(['title_id', 'stream', 'season', 'episode', 'cover', 'rating', 'comment', 'is_public'])]
class Series extends Model
{
    /** @use HasFactory<SeriesFactory> */
    use HasFactory;

    protected $attributes = [
        'season' => 1,
        'episode' => 0,
        'is_public' => false,
    ];

    protected function casts(): array
    {
        return [
            'season' => 'integer',
            'episode' => 'integer',
            'rating' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    /**
     * Series the user may see (§10.6): their own, plus public ones of accepted friends.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q
            ->where('user_id', $user->id)
            ->orWhere(fn ($q) => $q->where('is_public', true)->whereIn('user_id', $user->friendIds())));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Title, $this> */
    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class);
    }

    /**
     * What a poster card needs (Minha lista and Início).
     *
     * @return array<string, mixed>
     */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->title->name,
            'stream' => $this->stream,
            'season' => $this->season,
            'episode' => $this->episode,
            'rating' => $this->rating,
            'is_public' => $this->is_public,
            'cover_url' => $this->cover_url,
        ];
    }

    /** @return Attribute<string|null, never> */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn () => $this->cover ? Storage::disk('public')->url($this->cover) : null);
    }
}
