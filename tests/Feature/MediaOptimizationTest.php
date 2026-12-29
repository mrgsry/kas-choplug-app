<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\User;
use App\Services\Media\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    public function test_gallery_upload_is_resized_and_stored_as_webp(): void
    {
        $this->post(route('gallery.store'), [
            'photo' => UploadedFile::fake()->image('besar.jpg', 3000, 2000),
            'title' => 'Foto besar',
            'sort_order' => 0,
            'is_published' => 1,
        ])->assertRedirect(route('gallery.index'));

        $path = GalleryItem::firstOrFail()->path;
        $this->assertStringEndsWith('.webp', $path);

        $contents = Storage::disk('public')->get($path);
        $this->assertIsString($contents);
        $this->assertSame(['mime' => 'image/webp', 'width' => 1400, 'height' => 933], $this->imageMeta($contents));
        $this->assertLessThan(200 * 1024, strlen($contents));
    }

    public function test_member_photo_upload_is_capped_for_avatars(): void
    {
        $this->post(route('members.store'), [
            'name' => 'Anggota Besar',
            'joined_at' => '2026-01-01',
            'photo' => UploadedFile::fake()->image('wajah.jpg', 1600, 1200),
        ])->assertSessionHasNoErrors();

        $member = Member::query()->where('name', 'Anggota Besar')->firstOrFail();
        $this->assertStringEndsWith('.webp', $member->photo_path);

        $contents = Storage::disk('public')->get($member->photo_path);
        $this->assertSame(['mime' => 'image/webp', 'width' => 480, 'height' => 360], $this->imageMeta($contents));
    }

    public function test_stored_media_is_publicly_cacheable_and_revalidates_with_etag(): void
    {
        Storage::disk('public')->put('gallery/foto.webp', str_repeat('x', 2048));
        Storage::disk('public')->put('members/nadia.webp', str_repeat('y', 2048));

        foreach (['/publik/media/gallery/foto.webp', '/publik/anggota/foto/nadia.webp', '/member-photos/nadia.webp'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $cacheControl = (string) $response->headers->get('Cache-Control');
            $this->assertStringContainsString('public', $cacheControl);
            $this->assertStringContainsString('max-age=2592000', $cacheControl);
            $this->assertTrue($response->headers->has('Last-Modified'));

            $etag = (string) $response->headers->get('ETag');
            $this->assertNotSame('', $etag);

            $this->get($url, ['If-None-Match' => $etag])->assertStatus(304);
            $this->get($url, ['If-Modified-Since' => gmdate('D, d M Y H:i:s', time() + 3600).' GMT'])->assertStatus(304);
        }
    }

    public function test_unreadable_image_falls_back_to_the_original_store(): void
    {
        $file = UploadedFile::fake()->createWithContent('catatan.txt', 'bukan gambar');

        $path = app(ImageOptimizer::class)->store($file, 'gallery');

        $this->assertStringEndsNotWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }

    private function imageMeta(string $contents): array
    {
        $info = getimagesizefromstring($contents);
        $this->assertIsArray($info);

        return ['mime' => $info['mime'], 'width' => $info[0], 'height' => $info[1]];
    }
}
