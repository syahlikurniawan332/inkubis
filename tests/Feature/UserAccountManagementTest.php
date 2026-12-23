<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_google_login_is_hidden_and_endpoints_are_disabled_by_default(): void
    {
        config()->set('services.google.enabled', false);
        config()->set('services.google.client_id', 'configured-client');
        config()->set('services.google.client_secret', 'configured-secret');

        $this->get('/login')->assertInertia(
            fn (Assert $page) => $page->where('canGoogleLogin', false)
        );
        $this->get('/auth-google-redirect')->assertNotFound();
        $this->get('/auth-google-callback')->assertNotFound();
    }

    public function test_super_admin_can_edit_an_account_without_changing_its_role(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->patch(route('admin.users.update', $user), [
            'name' => 'Nama Diperbarui',
            'email' => 'baru@example.com',
            'role' => 'super_admin',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Diperbarui',
            'email' => 'baru@example.com',
            'role' => 'user',
        ]);
    }

    public function test_super_admin_can_reset_a_user_password(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user', 'remember_token' => null]);

        $this->actingAs($admin)->put(route('admin.users.password', $user), [
            'password' => 'Password-Baru-123',
            'password_confirmation' => 'Password-Baru-123',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('Password-Baru-123', $user->password));
        $this->assertNotNull($user->remember_token);
    }

    public function test_super_admin_password_is_only_changed_from_its_own_profile(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $otherAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->put(route('admin.users.password', $otherAdmin), [
            'password' => 'Password-Baru-123',
            'password_confirmation' => 'Password-Baru-123',
        ])->assertSessionHasErrors('password');
    }

    public function test_regular_users_cannot_use_admin_account_actions(): void
    {
        $actor = User::factory()->create(['role' => 'user']);
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($actor)->patch(route('admin.users.update', $target), [
            'name' => 'Tidak Sah',
            'email' => 'tidaksah@example.com',
        ])->assertForbidden();

        $this->put(route('admin.users.password', $target), [
            'password' => 'Password-Baru-123',
            'password_confirmation' => 'Password-Baru-123',
        ])->assertForbidden();
    }
}
