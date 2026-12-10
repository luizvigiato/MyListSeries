<?php

namespace App\Http\Requests;

use App\Models\Series;
use App\Models\Title;
use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Create and update share the same fields (PLANEJAMENTO §10.4). */
class SeriesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'stream' => ['nullable', 'string', 'max:50'],
            'season' => ['nullable', 'integer', 'min:1', 'max:999'],
            'episode' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'rating' => ['nullable', 'integer', 'between:0,5'],
            'is_public' => ['boolean'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', ...ImageStore::rules(ImageStore::COVER)],
            'remove_cover' => ['boolean'],
            // Any image link; ImageStore::storeRemote refuses internal addresses (SSRF).
            'cover_remote' => ['nullable', 'string', 'max:2000', 'url:http,https'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('name')) {
                return;
            }

            $existing = $this->existingSeries();

            if ($existing) {
                $validator->errors()->add('name', __('series.already_in_list'));
                // Lets the form link to the series the user already has.
                $validator->errors()->add('existing_series', (string) $existing->id);
            }
        }];
    }

    /** The user's other series with the same catalog title, if any. */
    private function existingSeries(): ?Series
    {
        $current = $this->route('series');
        $currentId = $current instanceof Series ? $current->id : null;

        return $this->user()->series()
            ->whereHas('title', fn ($query) => $query->where('normalized_name', Title::normalize($this->string('name'))))
            ->when($currentId, fn ($query) => $query->whereKeyNot($currentId))
            ->first();
    }

    /** @return array<string, mixed> Columns for the series row; the cover file is handled by the controller. */
    public function seriesData(): array
    {
        return [
            'title_id' => Title::findOrCreateByName($this->string('name'))->id,
            'stream' => $this->validated('stream'),
            'season' => $this->validated('season') ?? 1,
            'episode' => $this->validated('episode') ?? 0,
            'rating' => $this->validated('rating'),
            'is_public' => $this->boolean('is_public'),
            'comment' => $this->validated('comment'),
        ];
    }
}
