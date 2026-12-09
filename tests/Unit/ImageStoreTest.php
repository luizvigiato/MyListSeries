<?php

namespace Tests\Unit;

use App\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageStoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_cover_is_saved_as_webp_poster_and_only_the_path_is_returned()
    {
        $path = app(ImageStore::class)->store(UploadedFile::fake()->image('my cover.jpg', 3000, 4000), ImageStore::COVER);

        $this->assertMatchesRegularExpression('#^covers/[0-9a-f-]{36}\.webp$#', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame([600, 900, IMAGETYPE_WEBP], array_slice(getimagesize(Storage::disk('public')->path($path)), 0, 3));
    }

    public function test_photo_is_saved_as_400_square_webp()
    {
        $path = app(ImageStore::class)->store(UploadedFile::fake()->image('me.png', 1200, 800), ImageStore::PHOTO);

        $this->assertStringStartsWith('photos/', $path);
        $this->assertSame([400, 400], array_slice(getimagesize(Storage::disk('public')->path($path)), 0, 2));
    }

    public function test_small_images_are_not_upscaled()
    {
        $path = app(ImageStore::class)->store(UploadedFile::fake()->image('small.jpg', 300, 450), ImageStore::COVER);

        $this->assertSame([300, 450], array_slice(getimagesize(Storage::disk('public')->path($path)), 0, 2));
    }

    public function test_file_name_never_uses_the_uploaded_name()
    {
        $path = app(ImageStore::class)->store(UploadedFile::fake()->image('../../evil.jpg', 600, 900), ImageStore::COVER);

        $this->assertStringNotContainsString('evil', $path);
    }

    public function test_delete_removes_the_file_and_ignores_null()
    {
        $store = app(ImageStore::class);
        $path = $store->store(UploadedFile::fake()->image('a.jpg', 600, 900), ImageStore::COVER);

        $store->delete($path);
        $store->delete(null);

        Storage::disk('public')->assertMissing($path);
    }
}
