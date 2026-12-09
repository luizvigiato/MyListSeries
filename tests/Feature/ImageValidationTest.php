<?php

namespace Tests\Feature;

use App\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ImageValidationTest extends TestCase
{
    private function errors(UploadedFile $file, string $kind = ImageStore::COVER): array
    {
        return Validator::make(['cover' => $file], ['cover' => ImageStore::rules($kind)])->errors()->get('cover');
    }

    public function test_valid_images_pass()
    {
        $this->assertSame([], $this->errors(UploadedFile::fake()->image('a.jpg', 600, 900)));
        $this->assertSame([], $this->errors(UploadedFile::fake()->image('a.webp', 600, 900)));
        $this->assertSame([], $this->errors(UploadedFile::fake()->image('a.png', 128, 128), ImageStore::PHOTO));
    }

    public function test_rejects_files_over_5_mb()
    {
        $this->assertNotEmpty($this->errors(UploadedFile::fake()->image('a.jpg', 600, 900)->size(5121)));
    }

    public function test_rejects_svg_and_gif()
    {
        $svg = UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="900"><script>alert(1)</script></svg>');

        $this->assertNotEmpty($this->errors($svg));
        $this->assertNotEmpty($this->errors(UploadedFile::fake()->image('a.gif', 600, 900)));
    }

    public function test_rejects_images_below_minimum_or_above_6000_px()
    {
        $this->assertNotEmpty($this->errors(UploadedFile::fake()->image('a.jpg', 299, 450)));
        $this->assertNotEmpty($this->errors(UploadedFile::fake()->image('a.jpg', 127, 127), ImageStore::PHOTO));
        $this->assertNotEmpty($this->errors(UploadedFile::fake()->image('a.jpg', 6001, 900)));
    }

    public function test_dimension_message_is_translated_and_explains_the_limits()
    {
        app()->setLocale('pt_BR');

        $this->assertSame(
            ['A capa precisa ter entre 300×450 e 6000×6000 pixels.'],
            $this->errors(UploadedFile::fake()->image('a.jpg', 100, 100)),
        );
    }
}
