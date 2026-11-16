<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_upgrades_the_previous_demo_account_and_keeps_its_password(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin LigaHub', 'email' => 'admin@ligahub.test', 'role' => 'fan',
        ]);
        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);
        $this->assertDatabaseCount('users', count(User::ROLES));
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame($admin->password, $admin->fresh()->password);
    }

    public function test_demo_admin_logs_in_through_fortify_and_logs_out(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ligahub.test')->firstOrFail();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('name="remember"', false);
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertCookie(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($admin);
        $this->assertSame('admin', $admin->role);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('login'))->assertRedirect(route('dashboard'));
        $this->get(route('register'))->assertRedirect(route('dashboard'));
        $this->post(route('register.store'), [])->assertRedirect(route('dashboard'));
        $this->get(route('logout'))->assertMethodNotAllowed();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_confirm_their_password(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('password.confirm'))->assertOk()->assertSee('Confirmar contraseña');
        $this->post(route('password.confirm.store'), ['password' => ['invalid']])->assertSessionHasErrors('password');
        $this->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_invalid_login_is_rejected_and_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
                ->assertRedirect(route('login'))->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_auth_forms_handle_unexpected_types_without_rendering_old_passwords(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => ['unexpected'],
            'password' => 'secret-not-to-render',
            'remember' => ['unexpected'],
        ])->assertSessionHasErrors(['email', 'remember']);
        $this->get(route('login'))->assertOk()->assertDontSee('secret-not-to-render');

        User::factory()->create(['email' => 'fan@example.test']);
        $this->post(route('register.store'), [
            'name' => 'LigaHub fan',
            'email' => 'FAN@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_password_recovery_renders_sends_and_accepts_only_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->get(route('password.request'))->assertOk()->assertSee('Recuperar contraseña');
        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Notification::sent($user, ResetPassword::class)->first()->token;
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $this->get($resetUrl)->assertOk()->assertSee($user->email)->assertSee($token);
        $data = ['email' => $user->email, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->from($resetUrl)->post(route('password.update'), ['token' => 'invalid', ...$data])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->post(route('password.update'), ['token' => $token, ...$data])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->post(route('password.update'), ['token' => $token, ...$data])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => $data['password']])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
