<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_portuguese_browser_gets_portuguese_messages()
    {
        $this->withHeader('Accept-Language', 'pt-BR,pt;q=0.9')
            ->post(route('login.store'), [])
            ->assertSessionHasErrors(['email' => 'O campo e-mail é obrigatório.']);
    }

    public function test_unsupported_browser_language_falls_back_to_english()
    {
        $this->withHeader('Accept-Language', 'fr-FR')
            ->post(route('login.store'), [])
            ->assertSessionHasErrors(['email' => 'The email field is required.']);
    }

    public function test_selected_language_wins_over_browser()
    {
        $this->post(route('locale.update'), ['locale' => 'en']);

        $this->withHeader('Accept-Language', 'pt-BR')
            ->post(route('login.store'), [])
            ->assertSessionHasErrors(['email' => 'The email field is required.']);
    }

    public function test_user_preference_wins_over_session_and_browser()
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->withSession(['locale' => 'pt_BR'])
            ->withHeader('Accept-Language', 'pt-BR')
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function test_shared_locale_prop_follows_the_browser()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('Accept-Language', 'pt-BR')
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'pt_BR'));
    }

    public function test_unsupported_locale_is_rejected()
    {
        $this->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');

        $this->assertNull(session('locale'));
    }

    public function test_logged_in_user_choice_is_saved()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('locale.update'), ['locale' => 'pt_BR']);

        $this->assertSame('pt_BR', $user->fresh()->locale);
    }

    public function test_registration_keeps_the_selected_language()
    {
        $this->withSession(['locale' => 'pt_BR'])->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame('pt_BR', User::firstWhere('email', 'test@example.com')->locale);
    }

    public function test_password_reset_email_uses_the_user_language()
    {
        Notification::fake();

        $user = User::factory()->create(['locale' => 'pt_BR']);

        $this->withHeader('Accept-Language', 'en')
            ->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            fn ($notification, $channels, $notifiable, $locale) => $locale === 'pt_BR',
        );
    }
}
