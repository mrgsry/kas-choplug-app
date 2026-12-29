<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Models\UserLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_reach_user_management(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_level_keeps_full_access(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Daftar pengguna')
            ->assertSee('Tambah pengguna');
    }

    public function test_manager_can_create_update_and_delete_users(): void
    {
        $this->actingAs(User::factory()->create());
        $level = UserLevel::factory()->withAccess(['members' => 'read'])->create();

        $this->post(route('users.store'), [
            'name' => 'Petugas Kas',
            'email' => 'Petugas@Example.com',
            'user_level_id' => $level->id,
            'password' => 'rahasia123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $user = User::where('email', 'petugas@example.com')->firstOrFail();
        $this->assertSame($level->id, $user->user_level_id);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->put(route('users.update', $user), [
            'name' => 'Petugas Kas Baru',
            'email' => 'petugas@example.com',
            'user_level_id' => $level->id,
            'password' => '',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Petugas Kas Baru', $user->name);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->delete(route('users.destroy', $user))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_user_form_validates_email_and_password(): void
    {
        $this->actingAs(User::factory()->create());
        $level = UserLevel::factory()->create();
        $existing = User::factory()->create();

        $this->post(route('users.store'), [
            'name' => 'Duplikat',
            'email' => $existing->email,
            'user_level_id' => $level->id,
            'password' => 'pendek',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_read_only_level_can_browse_but_not_modify_members(): void
    {
        $level = UserLevel::factory()->withAccess(['members' => 'read', 'dashboard' => 'read'])->create();
        $viewer = User::factory()->create(['user_level_id' => $level->id]);
        $member = Member::create(['name' => 'Anggota Contoh', 'joined_at' => '2026-01-01', 'is_active' => true]);

        $this->actingAs($viewer)->get(route('members.index'))
            ->assertOk()
            ->assertSee('Anggota Contoh')
            ->assertDontSee('Tambah anggota');

        $this->post(route('members.store'), ['name' => 'Anggota Baru', 'joined_at' => '2026-02-01'])->assertForbidden();
        $this->put(route('members.update', $member), ['name' => 'Ubah Nama', 'joined_at' => '2026-02-01'])->assertForbidden();
        $this->delete(route('members.destroy', $member))->assertForbidden();
    }

    public function test_level_without_module_access_is_forbidden(): void
    {
        $level = UserLevel::factory()->withAccess(['members' => 'read'])->create();
        $user = User::factory()->create(['user_level_id' => $level->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('members.index'))->assertOk()->assertDontSee('Riwayat pembayaran');
    }

    public function test_read_only_user_module_hides_write_controls(): void
    {
        $level = UserLevel::factory()->withAccess(['users' => 'read', 'dashboard' => 'read'])->create();
        $viewer = User::factory()->create(['user_level_id' => $level->id]);
        $target = User::factory()->create();

        $this->actingAs($viewer)->get(route('users.index'))
            ->assertOk()
            ->assertSee($target->email)
            ->assertDontSee('Tambah pengguna');

        $this->post(route('users.store'), [
            'name' => 'Tidak Boleh',
            'email' => 'tidak@example.com',
            'user_level_id' => $level->id,
            'password' => 'rahasia123',
        ])->assertForbidden();
    }

    public function test_user_cannot_delete_own_account_or_change_own_level(): void
    {
        $admin = User::factory()->create();
        $otherLevel = UserLevel::factory()->create();

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'user_level_id' => $otherLevel->id,
        ])->assertSessionHasErrors('user_level_id');

        $this->assertNull($admin->fresh()->user_level_id);
    }

    public function test_level_in_use_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $level = UserLevel::factory()->withAccess(['members' => 'read'])->create();
        $member = User::factory()->create(['user_level_id' => $level->id]);

        $this->delete(route('users.levels.destroy', $level))->assertSessionHasErrors('level');
        $this->assertDatabaseHas('user_levels', ['id' => $level->id]);

        $member->update(['user_level_id' => null]);

        $this->delete(route('users.levels.destroy', $level))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('user_levels', ['id' => $level->id]);
        $this->assertDatabaseMissing('user_level_permissions', ['user_level_id' => $level->id]);
    }

    public function test_last_write_access_to_user_module_cannot_be_removed(): void
    {
        $level = UserLevel::factory()->withAccess(['users' => 'write', 'members' => 'write'])->create();
        $actor = User::factory()->create(['user_level_id' => $level->id]);

        $this->actingAs($actor)->put(route('users.levels.update', $level), [
            'name' => $level->name,
            'description' => 'Dicabut',
            'permissions' => ['users' => 'read', 'members' => 'write'],
        ])->assertSessionHasErrors('permissions');

        $this->assertTrue($level->fresh()->grantsWrite('users'));

        UserLevel::factory()->withAccess(['users' => 'write'])->create();

        $this->actingAs($actor)->put(route('users.levels.update', $level), [
            'name' => $level->name,
            'description' => 'Dicabut',
            'permissions' => ['users' => 'read'],
        ])->assertSessionHasNoErrors();

        $this->assertFalse($level->fresh()->grantsWrite('users'));
    }

    public function test_custom_level_matrix_is_stored_for_every_module(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('users.levels.store'), [
            'name' => 'Bendahara',
            'description' => 'Kelola iuran dan kas',
            'permissions' => [
                'dashboard' => 'read',
                'members' => 'read',
                'payments' => 'write',
                'transactions' => 'write',
                'reports' => 'read',
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.levels.index'));

        $level = UserLevel::where('name', 'Bendahara')->firstOrFail();

        $this->assertDatabaseHas('user_level_permissions', ['user_level_id' => $level->id, 'module' => 'payments', 'access' => 'write']);
        $this->assertDatabaseHas('user_level_permissions', ['user_level_id' => $level->id, 'module' => 'users', 'access' => 'none']);
        $this->assertSame(count(config('modules')), $level->permissions()->count());

        $this->get(route('users.levels.index'))->assertOk()->assertSee('Bendahara')->assertSee('2 tulis');
        $this->get(route('users.levels.edit', $level))->assertOk()->assertSee('Bendahara')->assertSee('Hak akses modul');
    }

    public function test_unknown_module_key_in_matrix_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('users.levels.store'), [
            'name' => 'Level Aneh',
            'permissions' => ['rahasia' => 'write'],
        ])->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('user_levels', ['name' => 'Level Aneh']);
    }

    public function test_read_only_level_renders_every_module_page_without_write_controls(): void
    {
        $modules = array_fill_keys(array_keys(config('modules')), 'read');
        $level = UserLevel::factory()->withAccess($modules)->create();
        $viewer = User::factory()->create(['user_level_id' => $level->id]);
        $this->actingAs($viewer);

        $pages = [
            'dashboard' => 'Catat pembayaran',
            'members.index' => 'Tambah anggota',
            'members.cards' => null,
            'payments.index' => 'Impor massal',
            'transactions.index' => 'Tambah transaksi',
            'reports.index' => null,
            'gallery.index' => 'Upload foto',
            'announcements.index' => 'Tambah informasi',
            'settings.fee' => 'Simpan tarif',
            'ai.index' => null,
            'users.index' => 'Tambah pengguna',
            'users.levels.index' => 'Tambah level',
            'users.levels.create' => 'Simpan level',
        ];

        foreach ($pages as $routeName => $hiddenText) {
            $response = $this->get(route($routeName))->assertOk();

            if ($hiddenText !== null) {
                $response->assertDontSee($hiddenText);
            }
        }

        // Halaman AI menyembunyikan panel pengaturan & form chat lewat kelas d-none agar skrip tetap jalan.
        $this->get(route('ai.index'))
            ->assertOk()
            ->assertSee('order-1 d-none" id="ai-settings-col"', false)
            ->assertSee('Akses baca saja: Anda dapat melihat riwayat percakapan');
    }

    public function test_read_only_level_cannot_submit_write_requests_on_any_module(): void
    {
        $modules = array_fill_keys(array_keys(config('modules')), 'read');
        $level = UserLevel::factory()->withAccess($modules)->create();
        $this->actingAs(User::factory()->create(['user_level_id' => $level->id]));

        $this->post(route('payments.store'), [])->assertForbidden();
        $this->post(route('transactions.store'), [])->assertForbidden();
        $this->put(route('settings.fee.update'), ['monthly_fee' => 1000])->assertForbidden();
        $this->post(route('gallery.store'), [])->assertForbidden();
        $this->post(route('announcements.store'), [])->assertForbidden();
        $this->post(route('ai.chat'), ['message' => 'Halo'])->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
        $this->post(route('users.levels.store'), [])->assertForbidden();
    }

    public function test_login_lands_on_first_accessible_module(): void
    {
        $level = UserLevel::factory()->withAccess(['payments' => 'read'])->create();
        $user = User::factory()->create(['user_level_id' => $level->id, 'password' => 'password']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('payments.index'));
    }
}
