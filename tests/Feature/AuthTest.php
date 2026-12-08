<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->customer()->create(['email' => 'a@example.com']);

        $this->post('/login', ['email' => 'a@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->from('/login')->post('/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.com']);

        $this->post('/login', ['email' => 'off@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_always_creates_a_customer_even_if_role_is_submitted(): void
    {
        $this->post('/register', [
            'name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
            'role' => 'admin', 'is_active' => 0,
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'eve@example.com')->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertTrue($user->is_active);
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $this->post('/register', ['name' => '', 'email' => 'dup@example.com', 'password' => 'short', 'password_confirmation' => 'x'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_deactivated_user_with_active_session_is_logged_out(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
    }

    // ---- API ----------------------------------------------------------

    public function test_api_register_returns_token_and_customer_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Api User', 'email' => 'api@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.role', 'customer')->assertJsonStructure(['token']);
    }

    public function test_api_login_and_authenticated_request(): void
    {
        User::factory()->customer()->create(['email' => 'c@example.com']);

        $token = $this->postJson('/api/login', ['email' => 'c@example.com', 'password' => 'password'])
            ->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.email', 'c@example.com');
    }

    public function test_api_login_with_wrong_credentials_returns_401(): void
    {
        User::factory()->create(['email' => 'c@example.com']);

        $this->postJson('/api/login', ['email' => 'c@example.com', 'password' => 'nope'])
            ->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
    }

    public function test_api_login_validation_error_format(): void
    {
        $this->postJson('/api/login', [])->assertStatus(422)
            ->assertJsonStructure(['message', 'code', 'errors' => ['email', 'password']])->assertJsonPath('code', 'validation_error');
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401)->assertJsonPath('code', 'unauthenticated');
    }

    public function test_api_logout_revokes_token(): void
    {
        User::factory()->create(['email' => 'c@example.com']);
        $token = $this->postJson('/api/login', ['email' => 'c@example.com', 'password' => 'password'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->actingAs($this->admin())->getJson('/api/nope')->assertStatus(404)->assertJsonPath('code', 'not_found');
    }
}
