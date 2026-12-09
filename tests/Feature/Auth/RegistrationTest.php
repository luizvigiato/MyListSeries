<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_register_with_phone_and_photo()
    {
        Storage::fake('public');

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '+55 (11) 99999-9999',
            'photo' => UploadedFile::fake()->image('me.jpg', 800, 800),
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors();

        $user = User::firstWhere('email', 'test@example.com');
        $this->assertSame('+5511999999999', $user->phone);
        Storage::disk('public')->assertExists($user->photo);
        $this->assertSame([400, 400], array_slice(getimagesize(Storage::disk('public')->path($user->photo)), 0, 2));
    }

    public function test_untouched_phone_prefix_is_saved_as_no_phone()
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '+55',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertNull(User::firstWhere('email', 'test@example.com')->phone);
    }

    public function test_required_fields_and_invalid_phone_show_errors()
    {
        $this->post(route('register.store'), ['phone' => '+55 (11) 9999-999'])
            ->assertSessionHasErrors(['name', 'email', 'password', 'phone']);

        $this->assertGuest();
    }
}
