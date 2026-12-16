<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_admin_can_create_edit_and_delete_a_user(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->withSession(['locale' => 'en'])->get(route('users.index'))->assertOk()
            ->assertSee('Users')->assertSee(route('users.create'))->assertDontSee(route('users.destroy', $admin->id));
        $this->get(route('users.create'))->assertOk();
        $this->post(route('users.store'), [
            'name' => 'New User', 'email' => 'new@example.com', 'role' => 'user',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));
        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->get(route('users.edit', $user->id))->assertOk()->assertSee('New User');
        $this->put(route('users.update', $user->id), [
            'name' => 'Updated', 'email' => 'updated@example.com', 'role' => 'admin', 'password' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));
        $this->assertTrue($user->fresh()->is_admin);
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
        $this->put(route('users.update', $user->id), [
            'name' => 'Updated', 'email' => 'updated@example.com', 'role' => 'user',
            'password' => 'newpassword123', 'password_confirmation' => 'newpassword123',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->delete(route('users.destroy', $user->id))
            ->assertOk()->assertJson(['success' => true, 'message' => 'User deleted.']);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_new_user_can_log_in_but_cannot_manage_users(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('users.store'), [
            'name' => 'New User', 'email' => 'login@example.com', 'role' => 'user',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login'), ['email' => 'login@example.com', 'password' => 'password123'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_user_management_validates_input_and_preserves_last_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->post(route('users.store'), [
            'name' => 'Name', 'email' => $admin->email, 'role' => 'admin',
            'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'password']);
        $this->put(route('users.update', $admin->id), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'user',
        ])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->is_admin);
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->delete(route('users.destroy', $admin->id))
            ->assertForbidden()->assertJson(['success' => false]);
        $this->assertNotNull($admin->fresh());
        $this->delete(route('profile.destroy', $admin->id))->assertForbidden();
    }

    public function test_non_admin_and_guest_cannot_manage_users_or_edit_other_profiles(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->actingAs($user);
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('users.index'));
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
        $this->get(route('users.edit', $admin->id))->assertForbidden();
        $this->put(route('users.update', $admin->id), [])->assertForbidden();
        $this->delete(route('users.destroy', $admin->id))->assertForbidden();
        $this->put(route('profile.update', $admin->id), [])->assertForbidden();
        $this->post(route('profile.password', $admin->id), [])->assertForbidden();
        $this->delete(route('profile.destroy', $user->id))->assertForbidden();
    }
}
