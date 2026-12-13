<?php

namespace App\Models;

use App\Jobs\FetchTitleDescription;
use Database\Factories\TitleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Normalizer;

/**
 * Shared catalog of series names (PLANEJAMENTO §7.5). Never deleted.
 *
 * @property int $id
 * @property string $name
 * @property string $normalized_name
 */
#[Fillable(['name', 'normalized_name'])]
class Title extends Model
{
    /** @use HasFactory<TitleFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['description_checked_at' => 'datetime'];
    }

    /** Queues the synopsis lookup unless it was already done (found or not). */
    public function describeLater(): void
    {
        if ($this->description_checked_at === null) {
            FetchTitleDescription::dispatch($this);
        }
    }

    /** " Attack On Titán " → "attack on titan". Also used by notes. */
    public static function normalize(string $name): string
    {
        // Decompose accents and drop the combining marks; other scripts stay as they are.
        $plain = preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize($name, Normalizer::FORM_D));

        return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower((string) $plain)));
    }

    /** The first spelling registered wins; later ones reuse it. */
    public static function findOrCreateByName(string $name): self
    {
        return self::firstOrCreate(
            ['normalized_name' => self::normalize($name)],
            ['name' => trim((string) preg_replace('/\s+/u', ' ', $name))],
        );
    }

    /**
     * Names containing the text (after normalize), names starting with it first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $text): void
    {
        $like = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], self::normalize($text));

        // Explicit ESCAPE '!': SQLite has no default; a backslash literal breaks MySQL.
        $query->whereRaw("normalized_name like ? escape '!'", ["%{$like}%"])
            ->orderByRaw("case when normalized_name like ? escape '!' then 0 else 1 end", ["{$like}%"]);
    }

    /** @return HasMany<Series, $this> */
    public function series(): HasMany
    {
        return $this->hasMany(Series::class);
    }
}
