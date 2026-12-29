<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/* web and api auth tests */
class AuthModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/workspace')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Sign in to FlowSphere');
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_user_can_register_via_web_and_lands_on_workspace(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alex Morgan',
            'email' => 'alex@flowsphere.test',
            'job_title' => 'Lead Developer',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('workspace.home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'alex@flowsphere.test',
            'account_status' => 'active',
        ]);
        $this->assertDatabaseHas('auth_activity_logs', [
            'event_type' => 'registered',
        ]);
    }

    public function test_user_can_login_and_logout_via_web(): void
    {
        $user = User::factory()->create([
            'email' => 'priya@flowsphere.test',
            'password' => Hash::make('SecretPass99'),
            'account_status' => 'active',
        ]);

        $this->post('/login', [
            'email' => 'priya@flowsphere.test',
            'password' => 'WrongPass1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => 'priya@flowsphere.test',
            'password' => 'SecretPass99',
        ])->assertRedirect(route('workspace.home'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivated_user_is_blocked_from_signing_in(): void
    {
        User::factory()->create([
            'email' => 'blocked@flowsphere.test',
            'password' => Hash::make('SecretPass99'),
            'account_status' => 'inactive',
        ]);

        $this->post('/login', [
            'email' => 'blocked@flowsphere.test',
            'password' => 'SecretPass99',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_api_register_login_me_and_logout_flow(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Rahul Dev',
            'email' => 'rahul@flowsphere.test',
            'password' => 'SecurePass12',
            'password_confirmation' => 'SecurePass12',
            'terms' => true,
            'device_name' => 'phpunit',
        ]);

        $registerResponse
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.email', 'rahul@flowsphere.test')
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);

        $token = $registerResponse->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'rahul@flowsphere.test');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_login_rejects_deactivated_user(): void
    {
        User::factory()->create([
            'email' => 'inactive@flowsphere.test',
            'password' => Hash::make('SecurePass12'),
            'account_status' => 'inactive',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@flowsphere.test',
            'password' => 'SecurePass12',
        ])->assertForbidden()->assertJsonPath('status', false);
    }

    public function test_profile_and_password_update_require_auth_and_persist(): void
    {
        $user = User::factory()->create([
            'email' => 'me@flowsphere.test',
            'password' => Hash::make('OldPassword1'),
            'account_status' => 'active',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/profile', [
            'name' => 'Updated Name',
            'username' => 'updated_user',
            'job_title' => 'Architect',
            'timezone' => 'Asia/Kolkata',
            'notify_by_email' => false,
        ])->assertOk()->assertJsonPath('data.name', 'Updated Name');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'username' => 'updated_user',
            'timezone' => 'Asia/Kolkata',
            'notify_by_email' => 0,
        ]);

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'WrongOldPass',
            'password' => 'NewPassword2',
            'password_confirmation' => 'NewPassword2',
        ])->assertUnprocessable();

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'OldPassword1',
            'password' => 'NewPassword2',
            'password_confirmation' => 'NewPassword2',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword2', $user->fresh()->password));
    }

    public function test_forgot_password_sends_branded_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@flowsphere.test',
            'account_status' => 'active',
        ]);

        $this->post('/forgot-password', [
            'email' => 'reset@flowsphere.test',
        ])->assertSessionHas('status');

        Notification::assertSentTo($user, \App\Notifications\ResetPasswordNotification::class);
    }

    public function test_ajax_web_login_and_register_return_json_without_redirect(): void
    {
        $this->postJson('/login', [
            'email' => '',
            'password' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/register', [
            'name' => 'Maya Lin',
            'email' => 'maya@flowsphere.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'terms' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.redirect', route('workspace.home'));

        $this->post('/logout');

        $this->postJson('/login', [
            'email' => 'maya@flowsphere.test',
            'password' => 'WrongPass1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->postJson('/login', [
            'email' => 'maya@flowsphere.test',
            'password' => 'StrongPass123',
        ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.redirect', route('workspace.home'));
    }
}
