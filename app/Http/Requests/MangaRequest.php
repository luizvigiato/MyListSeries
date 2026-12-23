<?php

namespace App\Http\Requests;

use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;

class MangaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'chapter' => ['required', 'integer', 'min:0', 'max:65535'],
            'reading_url' => ['nullable', 'string', 'max:2000', 'url:http,https'],
            'source' => ['nullable', 'string', 'max:50'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', ...ImageStore::rules(ImageStore::COVER)],
            'remove_cover' => ['boolean'],
            // Any image link; ImageStore::storeRemote refuses internal addresses (SSRF).
            'cover_remote' => ['nullable', 'string', 'max:2000', 'url:http,https'],
        ];
    }

    /** @return array<string, mixed> Columns for the manga row; the cover file is handled by the controller. */
    public function mangaData(): array
    {
        $url = $this->validated('reading_url');
        // Empty site name: the reading link's host says where it is read.
        $host = $url ? preg_replace('/^www\./i', '', (string) parse_url($url, PHP_URL_HOST)) : null;

        return [
            'name' => trim($this->string('name')),
            'chapter' => (int) $this->validated('chapter'),
            'reading_url' => $url,
            'source' => $this->validated('source') ?? ($host ? mb_substr($host, 0, 50) : null),
            'rating' => $this->validated('rating'),
            'comment' => $this->validated('comment'),
        ];
    }
}
