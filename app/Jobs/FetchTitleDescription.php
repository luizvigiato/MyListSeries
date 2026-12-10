<?php

namespace App\Jobs;

use App\Models\Title;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/**
 * Looks up a title's synopsis: TMDB in Portuguese, TMDB in English, then AniList.
 * TMDB is skipped without TMDB_API_KEY. HTTP errors throw, so the queue retries.
 */
class FetchTitleDescription implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Title $title) {}

    /** @return list<int> seconds before the 2nd and 3rd attempts */
    public function backoff(): array
    {
        return [30, 300];
    }

    /** One pending lookup per title, even if several people add it at once. */
    public function uniqueId(): string
    {
        return (string) $this->title->id;
    }

    public function handle(): void
    {
        if ($this->title->description_checked_at !== null) {
            return;
        }

        $source = 'tmdb';
        $description = $this->fromTmdb();
        if ($description === null) {
            $source = 'anilist';
            $description = $this->fromAniList();
        }

        $this->title->forceFill([
            'description' => $description,
            'description_source' => $description === null ? null : $source,
            'description_checked_at' => now(),
        ])->save();
    }

    private function fromTmdb(): ?string
    {
        $key = config('services.tmdb.key');

        if (! $key) {
            return null;
        }

        $tmdb = Http::baseUrl('https://api.themoviedb.org/3')->timeout(10)->acceptJson();
        // TMDB offers two credentials: the "API Read Access Token" (a JWT, "eyJ…") goes in a
        // Bearer header; the short "API Key" goes in the query string.
        $auth = [];
        if (str_starts_with($key, 'eyJ')) {
            $tmdb->withToken($key);
        } else {
            $auth = ['api_key' => $key];
        }

        $show = $tmdb->get('search/tv', [...$auth, 'query' => $this->title->name, 'language' => 'pt-BR'])
            ->throw()->json('results.0');

        if (! $show) {
            return null;
        }

        // TMDB returns an empty overview when there's no Portuguese text.
        return self::clean($show['overview'] ?? '')
            ?? self::clean($tmdb->get("tv/{$show['id']}", [...$auth, 'language' => 'en-US'])->throw()->json('overview') ?? '');
    }

    private function fromAniList(): ?string
    {
        $description = Http::timeout(10)->acceptJson()
            ->post('https://graphql.anilist.co', [
                'query' => 'query ($search: String) { Page(perPage: 1) { media(search: $search, type: ANIME) { description(asHtml: false) } } }',
                'variables' => ['search' => $this->title->name],
            ])
            ->throw()
            ->json('data.Page.media.0.description');

        return self::clean((string) $description);
    }

    /** Plain text: AniList sends <br> and <i> even with asHtml: false. */
    private static function clean(string $text): ?string
    {
        $text = html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $text) ?? ''), ENT_QUOTES | ENT_HTML5);
        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $text)));

        return $text === '' ? null : $text;
    }
}
