<?php

namespace App\Models;

use Database\Factories\MangaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A manga the user reads. Private to its owner; each one is read on its own site (reading_url).
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property int $chapter
 * @property string|null $reading_url
 * @property string|null $source
 * @property string|null $cover
 * @property int|null $rating
 * @property string|null $comment
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $cover_url
 */
#[Fillable(['name', 'chapter', 'reading_url', 'source', 'cover', 'rating', 'comment', 'finished_at'])]
class Manga extends Model
{
    /** @use HasFactory<MangaFactory> */
    use HasFactory;

    protected $attributes = [
        'chapter' => 0,
    ];

    protected function casts(): array
    {
        return [
            'chapter' => 'integer',
            'rating' => 'integer',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, mixed> */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'chapter' => $this->chapter,
            'reading_url' => $this->reading_url,
            'source' => $this->source,
            'rating' => $this->rating,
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
