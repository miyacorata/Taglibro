<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/article')->assertRedirect(route('login'));
    }

    public function test_login_redirects_to_cognito(): void
    {
        $response = $this->get('/login');

        $response->assertRedirect();
        $this->assertStringContainsString('/oauth2/authorize', $response->headers->get('Location'));
        $response->assertSessionHas('oauth2state');
    }

    public function test_callback_with_invalid_state_is_rejected(): void
    {
        $this->withSession(['oauth2state' => 'expected'])
            ->get('/callback?state=wrong&code=dummy')
            ->assertRedirect('/')
            ->assertSessionHasErrors();
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAsCognito($user)
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAsCognito($user)
            ->post(route('user.update'), [
                'user_sub' => $user->sub,
                'icon_url' => 'https://example.com/icon.png',
                'biography' => '更新後の自己紹介',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'icon_url' => 'https://example.com/icon.png',
            'biography' => '更新後の自己紹介',
        ]);
    }

    public function test_user_cannot_update_other_users_profile(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAsCognito($me)
            ->post(route('user.update'), [
                'user_sub' => $other->sub,
                'biography' => '乗っ取り',
            ])
            ->assertForbidden();
    }
}
