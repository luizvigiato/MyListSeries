<?php

namespace App\Http\Controllers;

use App\Models\Title;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TitleController extends Controller
{
    /** Catalog suggestions while typing a series name: names only, never who added them. */
    public function search(Request $request): JsonResponse
    {
        $query = Title::normalize((string) $request->query('q'));

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $like = addcslashes($query, '\\%_');

        $titles = Title::query()
            // Explicit ESCAPE: SQLite (tests) has no default escape character, Postgres does.
            ->whereRaw("normalized_name like ? escape '\\'", ["%{$like}%"])
            // Names that start with the typed text come first.
            ->orderByRaw("case when normalized_name like ? escape '\\' then 0 else 1 end", ["{$like}%"])
            ->orderBy('normalized_name')
            ->limit(8)
            ->get(['id', 'name']);

        return response()->json($titles);
    }
}
