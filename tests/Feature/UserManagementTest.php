<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_cannot_access_user_management(): void
    {
        $this->seed();
        $petugas = User::where('role', 'petugas')->firstOrFail();

        $this->actingAs($petugas)
            ->get('/admin/petugas')
            ->assertForbidden();
    }

    public function test_superadmin_can_crud_users_but_cannot_delete_self(): void
    {
        $this->seed();
        $superadmin = User::where('role', 'superadmin')->firstOrFail();

        $this->actingAs($superadmin)
            ->get('/admin/petugas')
            ->assertOk()
            ->assertSee($superadmin->name);

        $this->actingAs($superadmin)->post('/admin/petugas', [
            'name'                  => 'Petugas Baru',
            'nip'                   => '199505052020011001',
            'email'                 => 'petugas.baru@barantin.go.id',
            'role'                  => 'petugas',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'petugas.baru@barantin.go.id')->firstOrFail();

        $this->actingAs($superadmin)
            ->delete("/admin/petugas/{$created->id}")
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);

        // Tidak boleh menghapus diri sendiri
        $this->actingAs($superadmin)
            ->delete("/admin/petugas/{$superadmin->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
    }
}
