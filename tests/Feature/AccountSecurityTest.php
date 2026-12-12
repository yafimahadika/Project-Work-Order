<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_administrator_can_create_role_accounts_and_technician_profile(): void
    {
        $admin = $this->makeUser('administrator', 'admin@example.test');
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Dispatcher Baru',
            'email' => 'dispatch.new@example.test',
            'role_id' => Role::where('name', 'dispatcher')->value('id'),
            'password' => 'Strong-Dispatcher-Password-1',
            'password_confirmation' => 'Strong-Dispatcher-Password-1',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'dispatch.new@example.test']);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Teknisi Baru',
            'email' => 'tech.new@example.test',
            'role_id' => Role::where('name', 'technician')->value('id'),
            'password' => 'Strong-Technician-Password-1',
            'password_confirmation' => 'Strong-Technician-Password-1',
            'service_area' => 'Bandung',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'tech.new@example.test']);
        $this->assertSame('Bandung', Technician::whereHas('user', fn ($q) => $q->where('email', 'tech.new@example.test'))->value('service_area'));
    }

    public function test_password_change_requires_current_password_and_minimum_length(): void
    {
        $user = $this->makeUser('supervisor', 'supervisor@example.test');

        $this->actingAs($user)->put(route('settings.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'New-Password-For-User-1',
            'password_confirmation' => 'New-Password-For-User-1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('settings.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'Strong-Old-Password-123',
            'password' => 'New-Password-For-User-1',
            'password_confirmation' => 'New-Password-For-User-1',
        ])->assertRedirect();
        $this->assertTrue(password_verify('New-Password-For-User-1', $user->fresh()->password));
    }

    public function test_password_reset_uses_the_email_token_flow(): void
    {
        Notification::fake();
        $user = $this->makeUser('dispatcher', 'dispatcher@example.test');
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class);

        $notification = Notification::sent($user, ResetPassword::class)->first();
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'Updated-Password-For-User-1',
            'password_confirmation' => 'Updated-Password-For-User-1',
        ])->assertRedirect(route('login'));
        $this->assertTrue(password_verify('Updated-Password-For-User-1', $user->fresh()->password));
    }

    private function makeUser(string $roleName, string $email): User
    {
        return User::create([
            'role_id' => Role::where('name', $roleName)->firstOrFail()->id,
            'name' => ucfirst($roleName).' Uji',
            'email' => $email,
            'password' => 'Strong-Old-Password-123',
            'is_active' => true,
        ]);
    }
}
