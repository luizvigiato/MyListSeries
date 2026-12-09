<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Support\ImageStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Phone, photo and language on the profile page, and file cleanup on account deletion. */
class ProfileExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function userWithPhoto(): User
    {
        return User::factory()->create([
            'photo' => app(ImageStore::class)->store(UploadedFile::fake()->image('old.jpg', 400, 400), ImageStore::PHOTO),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function update(User $user, array $data): TestResponse
    {
        return $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            ...$data,
        ]);
    }

    public function test_phone_is_normalized_and_can_be_cleared()
    {
        $user = User::factory()->create();

        $this->update($user, ['phone' => '+1 415 555 0123'])->assertSessionHasNoErrors();
        $this->assertSame('+14155550123', $user->refresh()->phone);

        $this->update($user, ['phone' => '+55'])->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->phone);

        $this->update($user, ['phone' => '+55 (11) 9999'])->assertSessionHasErrors('phone');
    }

    public function test_changing_the_photo_deletes_the_old_file()
    {
        $user = $this->userWithPhoto();
        $old = $user->photo;

        $this->update($user, ['photo' => UploadedFile::fake()->image('new.jpg', 500, 500)])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotSame($old, $user->photo);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($user->photo);
    }

    public function test_removing_the_photo_deletes_the_file()
    {
        $user = $this->userWithPhoto();
        $old = $user->photo;

        $this->update($user, ['remove_photo' => '1'])->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->photo);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_saving_without_touching_the_photo_keeps_it()
    {
        $user = $this->userWithPhoto();

        $this->update($user, ['name' => 'New Name'])->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists($user->refresh()->photo);
    }

    public function test_language_is_saved_and_used_right_away()
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->update($user, ['locale' => 'pt_BR'])->assertSessionHasNoErrors();

        $this->assertSame('pt_BR', $user->refresh()->locale);
        $this->get(route('profile.edit'))->assertInertia(fn ($page) => $page->where('locale', 'pt_BR'));

        $this->update($user, ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_deleting_the_account_deletes_the_photo()
    {
        $user = $this->userWithPhoto();
        $photo = $user->photo;

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($photo);
    }
}
