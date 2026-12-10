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
use Illuminate\Support\Collection;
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
#[Fillable(['title_id', 'stream', 'season', 'episode', 'cover', 'rating', 'comment', 'is_public', 'finished_at'])]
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
            'finished_at' => 'datetime',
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

    /**
     * Group average per title, in one query (§10.9): my own rating (even if
     * private) plus public series of accepted friends with a rating (0 counts).
     * Only titles at least one friend rated are returned; `count` is friends.
     *
     * @param  iterable<int>  $titleIds
     * @return Collection<int, array{average: float, count: int, includes_me: bool}>
     */
    public static function friendsRatings(User $user, iterable $titleIds): Collection
    {
        return self::query()
            ->whereIn('title_id', collect($titleIds)->unique()->values())
            ->whereNotNull('rating')
            ->where(fn ($q) => $q
                ->where('user_id', $user->id)
                ->orWhere(fn ($q) => $q->where('is_public', true)->whereIn('user_id', $user->friendIds())))
            ->groupBy('title_id')
            ->selectRaw('title_id, avg(rating) as average, count(*) as total, sum(case when user_id = ? then 1 else 0 end) as mine', [$user->id])
            ->toBase()
            ->get()
            ->filter(fn ($row) => $row->total > $row->mine)
            ->mapWithKeys(fn ($row) => [(int) $row->title_id => [
                'average' => round((float) $row->average, 1),
                'count' => (int) $row->total - (int) $row->mine,
                'includes_me' => $row->mine > 0,
            ]]);
    }

    /**
     * @param  Collection<int, self>  $series
     * @return Collection<int, array<string, mixed>>
     */
    public static function cardsFor(User $user, Collection $series): Collection
    {
        $ratings = self::friendsRatings($user, $series->pluck('title_id'));

        return $series->map(fn (self $item) => $item->toCard($ratings->get($item->title_id)))->values();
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
     * @param  array{average: float, count: int, includes_me: bool}|null  $friendsRating
     * @return array<string, mixed>
     */
    public function toCard(?array $friendsRating = null): array
    {
        return [
            'friends_rating' => $friendsRating,
            'id' => $this->id,
            'name' => $this->title->name,
            'stream' => $this->stream,
            'season' => $this->season,
            'episode' => $this->episode,
            'rating' => $this->rating,
            'is_public' => $this->is_public,
            'cover_url' => $this->cover_url,
            'finished' => $this->finished_at !== null,
        ];
    }

    /** @return Attribute<string|null, never> */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn () => $this->cover ? Storage::disk('public')->url($this->cover) : null);
    }
}
