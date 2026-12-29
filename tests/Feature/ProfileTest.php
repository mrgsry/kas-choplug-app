<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_records_session_start_for_sidebar_profile(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('login_at');
    }

    public function test_sidebar_shows_profile_name_username_role_and_session_time(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(9)->addMinutes(5));

        $level = UserLevel::factory()->withAccess(['dashboard' => 'read'])->create(['name' => 'Bendahara']);
        $user = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'user_level_id' => $level->id,
        ]);

        $this->actingAs($user)
            ->withSession(['login_at' => now()->toIso8601String()])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('siti@example.com')
            ->assertSee('Bendahara')
            ->assertSee('<span aria-hidden="true">SA</span>', false)
            ->assertSee('Sesi login: '.now()->translatedFormat('d M Y, H:i'));
    }

    public function test_sidebar_profile_uses_full_access_label_without_level(): void
    {
        $user = User::factory()->create(['name' => 'Admin Utama']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Admin Utama')
            ->assertSee('Akses penuh')
            ->assertSee('Sesi login: aktif');
    }

    public function test_guest_cannot_open_profile_pages(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), ['remove_photo' => '1'])->assertRedirect(route('login'));
    }

    public function test_user_can_upload_replace_and_remove_own_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'photo' => UploadedFile::fake()->image('avatar.jpg', 240, 240),
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

        $path = $user->fresh()->photo_path;
        $this->assertNotNull($path);
        $this->assertStringStartsWith('avatars/', $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($user->fresh()->photo_url)
            ->assertSee('Hapus foto profil saat ini');

        $this->actingAs($user)->get($user->fresh()->photo_url)->assertOk();

        $this->actingAs($user)->put(route('profile.update'), [
            'photo' => UploadedFile::fake()->image('avatar-baru.png', 240, 240),
        ])->assertSessionHasNoErrors();

        $newPath = $user->fresh()->photo_path;
        $this->assertNotSame($path, $newPath);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists($newPath);

        $this->actingAs($user)->put(route('profile.update'), ['remove_photo' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($user->fresh()->photo_path);
        Storage::disk('public')->assertMissing($newPath);
    }

    public function test_profile_photo_rejects_invalid_type_size_and_empty_submission(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        $this->actingAs($user)->put(route('profile.update'), [
            'photo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ])->assertSessionHasErrors('photo');

        $this->actingAs($user)->put(route('profile.update'), [])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->photo_path);
    }

    public function test_profile_photo_route_rejects_missing_or_unsafe_filenames(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile/photo/tidak-ada.webp')->assertNotFound();
        $this->actingAs($user)->get('/profile/photo/..%2F.env')->assertNotFound();
        $this->actingAs($user)->get('/profile/photo/rahasia.txt')->assertNotFound();
    }
}
