<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login_and_registration_is_disabled(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_valid_admin_can_sign_in_and_sign_out(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Signed in', 'subject_id' => $admin->id]);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_non_administrator_cannot_sign_in_or_access_studio(): void
    {
        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'unknown@example.com', 'password' => 'incorrect']);
        }
        $this->post('/admin/login', ['email' => 'unknown@example.com', 'password' => 'incorrect'])->assertTooManyRequests();
    }

    public function test_password_change_requires_current_password_and_updates_hash(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->put('/admin/account', ['current_password' => 'wrong', 'password' => 'NewStrongPassword123', 'password_confirmation' => 'NewStrongPassword123'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
        $this->put('/admin/account', ['current_password' => 'password', 'password' => 'NewStrongPassword123', 'password_confirmation' => 'NewStrongPassword123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewStrongPassword123', $admin->fresh()->password));
    }
}
