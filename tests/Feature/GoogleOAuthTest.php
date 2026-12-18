<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Mockery;
use Tests\TestCase;

final class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_returns_authorization_url(): void
    {
        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('redirect')->once()->andReturn(
            new RedirectResponse('https://accounts.google.com/o/oauth2/auth?client_id=test')
        );

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->getJson('/api/v1/auth/google/redirect');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.redirect_url', 'https://accounts.google.com/o/oauth2/auth?client_id=test');
    }

    public function test_google_callback_creates_new_employee_and_issues_token(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUserContract::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-1001');
        $socialiteUser->shouldReceive('getName')->andReturn('Citra Lestari');
        $socialiteUser->shouldReceive('getEmail')->andReturn('citra@gmail.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar.jpg');

        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->getJson('/api/v1/auth/google/callback');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_new_user', true)
            ->assertJsonPath('data.user.email', 'citra@gmail.com')
            ->assertJsonPath('data.user.role', 'employee')
            ->assertJsonPath('data.user.has_google_oauth', true)
            ->assertJsonStructure(['data' => ['access_token']]);

        $this->assertDatabaseHas('users', [
            'email' => 'citra@gmail.com',
            'google_id' => 'google-uid-1001',
            'role' => 'employee',
        ]);
    }

    public function test_google_callback_links_existing_user_by_email(): void
    {
        $existing = User::factory()->employee()->create([
            'email' => 'existing@gmail.com',
            'google_id' => null,
        ]);

        $socialiteUser = Mockery::mock(SocialiteUserContract::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-2002');
        $socialiteUser->shouldReceive('getName')->andReturn('Existing User');
        $socialiteUser->shouldReceive('getEmail')->andReturn('existing@gmail.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar2.jpg');

        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->getJson('/api/v1/auth/google/callback');

        $response->assertOk()
            ->assertJsonPath('data.is_new_user', false)
            ->assertJsonPath('data.user.id', $existing->id)
            ->assertJsonPath('data.user.has_google_oauth', true);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_token_login_authenticates_via_access_token(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUserContract::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-3003');
        $socialiteUser->shouldReceive('getName')->andReturn('Dedi Kurniawan');
        $socialiteUser->shouldReceive('getEmail')->andReturn('dedi@gmail.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);

        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('userFromToken')->with('valid-google-token')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->postJson('/api/v1/auth/google/token', [
            'access_token' => 'valid-google-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'dedi@gmail.com');
    }
}
