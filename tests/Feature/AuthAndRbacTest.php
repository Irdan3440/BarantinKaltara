<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_user_can_login_with_email(): void
    {
        $this->seed();

        $response = $this->post('/login', [
            'login'    => 'admin@barantin.go.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_petugas_can_login_with_nip(): void
    {
        $this->seed();

        $response = $this->post('/login', [
            'login'    => '199003152015022001',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->assertSame('petugas', auth()->user()->role);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->seed();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'login'    => 'admin@barantin.go.id',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }

        $response = $this->post('/login', [
            'login'    => 'admin@barantin.go.id',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@barantin.go.id')->firstOrFail();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
