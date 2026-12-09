<?php

namespace App\Http\Controllers;

use App\Models\Title;
use App\Support\ImageStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Cover suggestions from AniList (§11.5): free API, no key; anime only. */
class CoverSearchController extends Controller
{
    private const QUERY = <<<'GRAPHQL'
        query ($search: String) {
          Page(perPage: 8) {
            media(search: $search, type: ANIME) {
              id
              title { romaji english }
              coverImage { extraLarge }
            }
          }
        }
        GRAPHQL;

    public function search(Request $request): JsonResponse
    {
        $query = Title::normalize((string) $request->query('q'));

        if (mb_strlen($query) < 2) {
            return response()->json(['unavailable' => false, 'results' => []]);
        }

        $key = 'anilist-covers:'.md5($query);
        $results = Cache::get($key);

        if ($results === null) {
            $results = $this->fetch($query);

            if ($results === null) {
                // Not cached: the next try may work.
                return response()->json(['unavailable' => true, 'results' => []]);
            }

            Cache::put($key, $results, now()->addDay());
        }

        return response()->json(['unavailable' => false, 'results' => $results]);
    }

    /** @return array<int, array{title: string, url: string}>|null null when AniList is unreachable or erroring */
    private function fetch(string $query): ?array
    {
        try {
            $response = Http::timeout(5)->acceptJson()
                ->post('https://graphql.anilist.co', ['query' => self::QUERY, 'variables' => ['search' => $query]]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        /** @var array<int, array<string, mixed>> $media */
        $media = $response->json('data.Page.media', []);

        return collect($media)
            ->map(fn (array $media) => [
                'title' => (string) ($media['title']['english'] ?? $media['title']['romaji'] ?? ''),
                'url' => (string) ($media['coverImage']['extraLarge'] ?? ''),
            ])
            ->filter(fn (array $cover) => ImageStore::isAniListCover($cover['url']))
            ->values()
            ->all();
    }
}
