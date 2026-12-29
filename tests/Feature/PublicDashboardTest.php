<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function makePayment(Member $member, int $amount, string $paidAt, string $month, ?string $note = null): Payment
    {
        $payment = Payment::create([
            'member_id' => $member->id,
            'amount' => $amount,
            'paid_at' => $paidAt,
            'note' => $note,
        ]);
        $payment->months()->create(['member_id' => $member->id, 'month' => $month]);

        return $payment;
    }

    public function test_root_shows_public_dashboard_while_admin_pages_require_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Laporan kas Choplug')
            ->assertSee('action="'.route('public.home').'"', false)
            ->assertSee('action="'.route('public.home').'#ringkasan"', false);

        // /publik tetap berfungsi sebagai alias dan panel admin tetap terlindungi.
        $this->get('/publik')->assertOk()->assertSee('Laporan kas Choplug');
        $this->get('/admin')->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk();
        $this->get('/login')->assertRedirect(route('dashboard'));
    }

    public function test_public_dashboard_loads_without_login_and_hides_private_fields(): void
    {
        $member = Member::create([
            'name' => 'Nadia Putri',
            'nickname' => 'Nadia',
            'phone' => '081299990000',
            'joined_at' => now()->startOfMonth()->toDateString(),
            'is_active' => true,
        ]);
        $this->makePayment($member, 50000, now()->toDateString(), now()->startOfMonth()->toDateString(), 'Catatan internal rahasia');
        Transaction::create([
            'type' => 'expense', 'description' => 'Konsumsi rapat', 'amount' => 20000,
            'occurred_at' => now()->toDateString(), 'note' => 'Catatan internal kedua',
        ]);

        $response = $this->get('/publik');

        $response->assertOk()
            ->assertSee('Laporan kas Choplug')
            ->assertSee('Rp 30.000')
            ->assertSee('Nadia')
            ->assertDontSee('081299990000')
            ->assertDontSee('Catatan internal rahasia')
            ->assertDontSee('Catatan internal kedua')
            ->assertDontSee('name="csrf-token"', false);
    }

    public function test_published_gallery_photos_are_used_as_hero_background_slides(): void
    {
        GalleryItem::create([
            'path' => 'gallery/hero-one.jpg',
            'title' => 'Foto Hero Satu',
            'sort_order' => 1,
            'is_published' => true,
            'show_on_hero' => true,
        ]);
        GalleryItem::create([
            'path' => 'gallery/hero-draft.jpg',
            'title' => 'Foto Hero Draf',
            'sort_order' => 2,
            'is_published' => false,
            'show_on_hero' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-hero-gallery', false)
            ->assertSee(route('public.media', ['path' => 'gallery/hero-one.jpg'], false), false)
            ->assertDontSee('gallery/hero-draft.jpg');

        GalleryItem::create(['path' => 'gallery/hero-two.jpg', 'is_published' => true, 'show_on_hero' => true]);
        GalleryItem::create(['path' => 'gallery/hero-three.jpg', 'is_published' => true, 'show_on_hero' => true]);
        GalleryItem::create(['path' => 'gallery/hero-four.jpg', 'is_published' => true, 'show_on_hero' => true]);
        $response = $this->get('/');
        $response->assertOk()
            ->assertSee(route('public.media', ['path' => 'gallery/hero-one.jpg'], false), false)
            ->assertSee(route('public.media', ['path' => 'gallery/hero-two.jpg'], false), false)
            ->assertSee(route('public.media', ['path' => 'gallery/hero-three.jpg'], false), false);

        $this->assertSame(3, substr_count($response->getContent(), 'public-hero__image'));
    }

    public function test_summary_and_ledger_count_member_payments_exactly_once(): void
    {
        $member = Member::create([
            'name' => 'Bima',
            'joined_at' => now()->startOfMonth()->toDateString(),
            'is_active' => true,
        ]);
        $this->makePayment($member, 50000, now()->toDateString(), now()->startOfMonth()->toDateString());
        Transaction::create([
            'type' => 'income', 'description' => 'Donasi anggota', 'amount' => 15000,
            'occurred_at' => now()->toDateString(),
        ]);
        Transaction::create([
            'type' => 'expense', 'description' => 'Beli perlengkapan', 'amount' => 5000,
            'occurred_at' => now()->toDateString(),
        ]);

        $response = $this->get('/publik?period='.now()->format('Y-m'));

        // Pemasukan = 50.000 (iuran) + 15.000 (transaksi income) = 65.000, saldo = 60.000.
        $response->assertOk()
            ->assertSee('Rp 60.000')
            ->assertSee('Rp 65.000')
            ->assertSee('Rp 5.000')
            ->assertSee('Donasi anggota')
            ->assertSee('Beli perlengkapan');

        // Iuran hanya muncul sebagai satu entri ledger, bukan digandakan.
        $this->assertSame(1, substr_count($response->getContent(), 'Iuran anggota · '));
    }

    public function test_period_filter_limits_ledger_and_rejects_invalid_values(): void
    {
        $member = Member::create(['name' => 'Ayu', 'joined_at' => '2026-01-01', 'is_active' => true]);
        $this->makePayment($member, 40000, '2026-10-05', '2026-10-01');
        Transaction::create([
            'type' => 'expense', 'description' => 'Sewa tenda', 'amount' => 25000, 'occurred_at' => '2026-11-08',
        ]);

        $this->get('/publik?period=2026-10')
            ->assertOk()
            ->assertSee('Oktober 2026')
            ->assertSee('Iuran anggota · Oktober 2026')
            ->assertDontSee('Sewa tenda');

        $this->get('/publik?period=2026-11')
            ->assertOk()
            ->assertSee('Sewa tenda')
            ->assertDontSee('Iuran anggota · Oktober 2026');

        $this->get('/publik?period=2026-13')->assertRedirect()->assertSessionHasErrors('period');
        $this->get('/publik?period=abc')->assertRedirect()->assertSessionHasErrors('period');
    }

    public function test_quarter_period_shows_three_month_cash_flow_and_limits_transactions(): void
    {
        $member = Member::create(['name' => 'Ayu', 'joined_at' => '2026-01-01', 'is_active' => true]);
        $this->makePayment($member, 40000, '2026-02-05', '2026-02-01');
        Transaction::create([
            'type' => 'expense', 'description' => 'Biaya triwulan', 'amount' => 12000, 'occurred_at' => '2026-03-08',
        ]);
        Transaction::create([
            'type' => 'expense', 'description' => 'Biaya di luar triwulan', 'amount' => 9000, 'occurred_at' => '2026-04-02',
        ]);

        $this->get('/publik?period=2026-Q1')
            ->assertOk()
            ->assertSee('Triwulan 1 2026')
            ->assertSee('Perbandingan per bulan')
            ->assertSee('Rp 40.000')
            ->assertSee('Biaya triwulan')
            ->assertDontSee('Biaya di luar triwulan')
            ->assertSee('Jan')
            ->assertSee('Feb')
            ->assertSee('Mar');

        $this->get('/publik?period=2026-Q5')->assertRedirect()->assertSessionHasErrors('period');
    }

    public function test_dashboard_and_media_return_404_when_public_access_is_disabled(): void
    {
        $member = Member::create(['name' => 'Ayu', 'joined_at' => '2026-01-01', 'is_active' => true]);
        Storage::fake('public');
        Storage::disk('public')->put('gallery/foto.jpg', 'konten');

        config(['public.enabled' => false]);

        $this->get('/publik')->assertNotFound();
        $this->get('/publik/anggota/'.$member->id)->assertNotFound();
        $this->get('/publik/media/gallery/foto.jpg')->assertNotFound();
    }

    public function test_member_list_partial_responds_to_search_and_status_filters(): void
    {
        $month = now()->startOfMonth()->toDateString();
        $paid = Member::create(['name' => 'Nadia Putri', 'nickname' => 'Nadia', 'joined_at' => $month, 'is_active' => true]);
        Member::create(['name' => 'Bima Saputra', 'joined_at' => $month, 'is_active' => true]);
        Member::create(['name' => 'Nonaktif Saja', 'joined_at' => $month, 'is_active' => false]);
        $this->makePayment($paid, 50000, now()->toDateString(), $month);

        $this->get('/publik?partial=members&q=nadia')
            ->assertOk()
            ->assertSee('Nadia')
            ->assertDontSee('Bima Saputra')
            ->assertDontSee('Nonaktif Saja')
            ->assertDontSee('<html', false);

        $this->get('/publik?partial=members&status=paid')
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('Sudah bayar')
            ->assertDontSee('Bima Saputra');

        $this->get('/publik?partial=members&status=unpaid')
            ->assertOk()
            ->assertSee('Bima Saputra')
            ->assertSee('Belum bayar')
            ->assertDontSee('Nadia Putri');

        $this->get('/publik?partial=members&q=tidak-ada-nama')
            ->assertOk()
            ->assertSee('Tidak ada anggota yang cocok dengan pencarian');
    }

    public function test_member_panel_partial_and_detail_page_show_monthly_status_without_private_data(): void
    {
        $month = now()->startOfMonth()->toDateString();
        $period = now()->format('Y-m');
        $member = Member::create([
            'name' => 'Nadia Putri',
            'nickname' => 'Nadia',
            'phone' => '081277778888',
            'joined_at' => $month,
            'is_active' => true,
        ]);
        $this->makePayment($member, 50000, now()->toDateString(), $month, 'Catatan pribadi');

        $this->get("/publik/anggota/{$member->id}?partial=panel&period={$period}")
            ->assertOk()
            ->assertSee('Status per bulan')
            ->assertSee('Nadia')
            ->assertSee('Lunas')
            ->assertDontSee('<html', false)
            ->assertDontSee('081277778888')
            ->assertDontSee('Catatan pribadi')
            ->assertDontSee('Rp 50.000');

        $this->get("/publik/anggota/{$member->id}?period={$period}")
            ->assertOk()
            ->assertSee('Detail anggota')
            ->assertSee('Status per bulan')
            ->assertSee('Nadia')
            ->assertSee('#anggota', false)
            ->assertDontSee('081277778888');

        config(['public.show_payment_details' => true]);
        $this->get("/publik/anggota/{$member->id}?partial=panel&period={$period}")
            ->assertOk()
            ->assertSee('Rp 50.000')
            ->assertSee(now()->translatedFormat('d M Y'));

        $inactive = Member::create(['name' => 'Mantan Anggota', 'joined_at' => $month, 'is_active' => false]);
        $this->get("/publik/anggota/{$inactive->id}")->assertNotFound();
    }

    public function test_photo_and_media_routes_serve_public_files_and_block_other_paths(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('members/nadia.jpg', 'foto');
        Storage::disk('public')->put('gallery/kegiatan-1.jpg', 'galeri');
        Storage::disk('public')->put('activities/kegiatan-1.jpg', 'aktivitas');
        Storage::disk('public')->put('private/rahasia.jpg', 'rahasia');

        $member = Member::create([
            'name' => 'Nadia',
            'photo_path' => 'members/nadia.jpg',
            'joined_at' => now()->startOfMonth()->toDateString(),
            'is_active' => true,
        ]);

        $this->get('/publik/anggota/foto/nadia.jpg')->assertOk();
        $this->get('/publik/anggota/foto/tidak-ada.jpg')->assertNotFound();
        $this->get('/publik/media/gallery/kegiatan-1.jpg')->assertOk();
        $this->get('/publik/media/activities/kegiatan-1.jpg')->assertOk();
        $this->get('/publik/media/private/rahasia.jpg')->assertNotFound();
        $this->get('/publik/media/gallery/../../private/rahasia.jpg')->assertNotFound();

        $this->get('/publik')->assertOk()->assertSee('/publik/anggota/foto/nadia.jpg', false);

        config(['public.show_member_photos' => false]);
        $this->get('/publik/anggota/foto/nadia.jpg')->assertNotFound();
        $this->get("/publik/anggota/{$member->id}?partial=panel")
            ->assertOk()
            ->assertDontSee('/publik/anggota/foto/nadia.jpg', false);
    }

    public function test_activities_and_gallery_show_only_published_items_and_empty_states(): void
    {
        $this->get('/publik')
            ->assertOk()
            ->assertSee('Belum ada aktivitas yang dipublikasikan')
            ->assertSee('Galeri belum berisi foto');

        Storage::fake('public');
        Storage::disk('public')->put('activities/bakti-sosial.jpg', 'x');
        Storage::disk('public')->put('gallery/rapat-anggota.jpg', 'y');

        Activity::create([
            'title' => 'Bakti sosial Desember',
            'summary' => 'Berbagi sembako untuk warga',
            'occurred_at' => now()->subDays(2)->toDateString(),
            'photo_path' => 'activities/bakti-sosial.jpg',
            'is_published' => true,
        ]);
        Activity::create([
            'title' => 'Rapat rahasia pengurus',
            'occurred_at' => now()->toDateString(),
            'is_published' => false,
        ]);
        GalleryItem::create([
            'path' => 'gallery/rapat-anggota.jpg',
            'title' => 'Rapat Bulanan',
            'caption' => 'Rapat anggota bulanan',
            'taken_at' => now()->toDateString(),
            'sort_order' => 1,
            'is_published' => true,
        ]);
        GalleryItem::create([
            'path' => 'gallery/rahasia.jpg',
            'caption' => 'Foto internal pengurus',
            'is_published' => false,
        ]);

        $this->get('/publik')
            ->assertOk()
            ->assertSee('Bakti sosial Desember')
            ->assertSee('Berbagi sembako untuk warga')
            ->assertSee('Rapat anggota bulanan')
            ->assertSee('Rapat Bulanan')
            ->assertSee('gallery-mosaic__feature', false)
            ->assertSee('gallery-mosaic__item', false)
            ->assertSee('/publik/media/activities/bakti-sosial.jpg', false)
            ->assertSee('/publik/media/gallery/rapat-anggota.jpg', false)
            ->assertDontSee('Rapat rahasia pengurus')
            ->assertDontSee('Foto internal pengurus')
            ->assertDontSee('Belum ada aktivitas yang dipublikasikan')
            ->assertDontSee('Galeri belum berisi foto');
    }
}
