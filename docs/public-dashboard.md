# Rancangan Dashboard Publik Laporan Kas Choplug

## 1. Tujuan

Menyediakan dashboard publik yang bersifat **baca-saja** untuk membantu anggota dan pengunjung melihat transparansi kas Choplug. Dashboard merangkum kondisi kas, status iuran anggota, transaksi, aktivitas, dan dokumentasi kegiatan tanpa membuka fungsi administrasi.

Dokumen ini adalah rancangan UI/UX dan implementasi awal, bukan klaim bahwa halaman publik sudah tersedia. Route aplikasi yang ada saat ini berada di dalam middleware `auth`, sehingga route publik baca-saja perlu disiapkan secara terpisah.

## 2. Arah visual dan teknologi

### Arah visual

- Tema **light blue**: latar biru sangat muda/putih, bidang konten putih, teks biru navy untuk kontras, dan aksen biru langit untuk sorotan.
- Kesan bersih, tenang, transparan, dan komunitas; bukan template admin generik.
- Gunakan ritme layout dan ukuran tipografi yang bervariasi. Hindari deretan kartu identik, terlalu banyak border/shadow, gradient mencolok, serta dekorasi tanpa fungsi.
- Beri whitespace yang cukup, label data yang jelas, dan format Rupiah/tanggal yang konsisten.
- Pastikan kontras teks, indikator status, dan fokus keyboard mudah terlihat.

### Tailwind CSS

Gunakan **Tailwind CSS** untuk styling dashboard publik. Kondisi proyek saat ini:

- Aplikasi memakai Laravel Blade dan Vite.
- `resources/css/app.css` saat ini mengimpor Bootstrap dan AdminLTE.
- Dependency Tailwind belum tampak pada `package.json`/lockfile yang diperiksa.

Karena itu, integrasi Tailwind perlu menjadi langkah implementasi eksplisit: pasang dan konfigurasi Tailwind yang sesuai dengan versi proyek, lalu pastikan pemindaian class mencakup file Blade dashboard publik. Hindari mencampur utility Tailwind dan komponen Bootstrap/AdminLTE pada halaman yang sama tanpa batas styling yang jelas. Layout publik sebaiknya terpisah dari layout admin yang ada.

## 3. Susunan halaman

Urutan section yang disarankan:

1. **Header publik** — identitas/logo Choplug, navigasi anchor ke ringkasan, anggota, laporan, aktivitas, dan galeri.
2. **Hero/pengantar** — judul transparansi kas, periode laporan aktif, tanggal pembaruan data, dan ajakan untuk menjelajahi laporan.
3. **Ringkasan kas** — saldo saat ini, total pemasukan, total pengeluaran, serta jumlah anggota aktif. Hindari angka animasi yang membuat nilai sulit dibaca.
4. **Status iuran anggota** — daftar anggota yang dapat dicari dan dibuka untuk melihat pembayaran per bulan.
5. **Rincian kas** — daftar pemasukan dan pengeluaran dengan filter periode.
6. **Aktivitas Choplug** — timeline atau daftar kegiatan terbaru.
7. **Galeri** — carousel foto kegiatan dengan auto-slide dan kontrol manual.
8. **Footer** — identitas organisasi dan keterangan periode/sumber laporan yang relevan.

Dashboard perlu punya state loading bila data dimuat asinkron, state kosong yang informatif, dan penanganan jika foto tidak tersedia.

## 4. Ringkasan saldo dan transaksi

### Ringkasan

Tampilkan sekurangnya:

- Saldo kas: total pemasukan dikurangi total pengeluaran.
- Total pemasukan.
- Total pengeluaran.
- Jumlah anggota aktif.
- Periode atau tanggal cakupan data yang sedang ditampilkan.

Saat ini controller transaksi menghitung pemasukan dari total pembayaran iuran ditambah transaksi bertipe `income`, dan pengeluaran dari transaksi bertipe `expense`. Logika dashboard publik harus memakai definisi yang sama dan **tidak menghitung pembayaran iuran dua kali**.

### Daftar transaksi

Setiap entri transaksi menampilkan:

- Jenis transaksi: pemasukan atau pengeluaran.
- Keterangan.
- Tanggal transaksi.
- Nominal dalam format Rupiah.
- Catatan hanya jika aman untuk publik.

Sediakan filter periode (misalnya bulan/tahun) dan penanda visual pemasukan/pengeluaran yang tidak hanya mengandalkan warna. Urutan default terbaru lebih dahulu. Tentukan batas/paginasi agar daftar tetap ringan.

Pembayaran iuran memiliki data tanggal bayar, nominal, anggota, dan bulan iuran pada model yang ada. Untuk laporan publik, tentukan apakah iuran ditampilkan bersama transaksi kas atau sebagai bagian tersendiri; pastikan perhitungan total tetap konsisten.

## 5. Daftar anggota dan detail pembayaran

### Daftar anggota

- Tampilkan nama panggilan/nama anggota dan foto jika tersedia.
- Sediakan pencarian nama serta filter status pembayaran/periode.
- Tunjukkan status ringkas untuk periode yang dipilih, misalnya “sudah bayar” atau “belum lengkap”.
- Anggota dapat dipilih dengan klik maupun keyboard.

### Panel/detail anggota

Ketika anggota dipilih, buka panel detail, modal yang aksesibel, atau halaman detail yang nyaman di mobile. Tampilkan daftar bulan dengan status:

- **Lunas** — bulan tersebut tercatat pada data pembayaran.
- **Belum dibayar** — bulan tersebut belum tercatat lunas.
- Tanggal pembayaran dan nominal, jika tersedia dan memang diputuskan aman untuk publik.

Sediakan pilihan rentang/periode yang jelas. Jangan menyimpulkan pembayaran dari tanggal transaksi saja; gunakan relasi bulan pembayaran yang tercatat. Data yang tersedia mencakup `Member`, `Payment`, dan `PaymentMonth` beserta relasi pembayaran per bulan.

## 6. Aktivitas komunitas

Tampilkan aktivitas secara kronologis dengan tanggal, judul, ringkasan, dan foto opsional. Gunakan timeline sederhana atau daftar editorial yang tetap mudah dipindai.

**Catatan data:** pada struktur model/route yang diperiksa belum tampak entitas atau endpoint khusus aktivitas. Sebelum implementasi, tentukan sumber datanya—misalnya model aktivitas baru atau konten statis terkelola—serta kebutuhan pengelolaan dari admin. Jika belum ada aktivitas, tampilkan state kosong yang ramah, bukan section kosong tanpa penjelasan.

## 7. Galeri auto-slide

- Tampilkan foto kegiatan dalam carousel dengan caption/tanggal bila tersedia.
- Auto-slide berjalan dengan jeda yang cukup agar konten sempat dibaca.
- Sediakan tombol sebelumnya/berikutnya dan indikator posisi slide.
- Jeda auto-slide saat pointer berada di atas galeri atau ketika pengguna berinteraksi; sediakan cara pause/play yang jelas bila carousel bergerak otomatis.
- Pastikan kontrol memiliki label aksesibel, dapat dioperasikan dengan keyboard, dan gambar memiliki teks alternatif.
- Pada layar kecil, gunakan ukuran gambar yang sesuai dan hindari layout yang menyebabkan scroll horizontal halaman.

**Catatan data:** belum tampak model atau route galeri khusus pada struktur yang diperiksa. Perlu diputuskan sumber file, penyimpanan, metadata caption/tanggal, dan siapa yang mengelola konten galeri.

## 8. Animasi dan interaksi scroll

Gunakan animasi untuk memperjelas struktur dan memberi rasa gerak yang halus, bukan sebagai pengganti hierarki visual.

- **Parallax ringan** pada elemen dekoratif/visual hero; konten teks dan angka utama tidak boleh ikut bergerak berlebihan.
- **Pinned section** untuk ringkasan atau navigasi periode pada desktop jika membantu konteks selama pengguna menelusuri laporan. Nonaktifkan atau sederhanakan pada viewport kecil agar tidak menutup konten.
- **Reveal on scroll** dengan pergeseran kecil dan opacity untuk section/konten yang masuk viewport. Hindari menunda tampilan informasi penting terlalu lama.
- Transisi hover, focus, buka/tutup panel anggota, dan perpindahan slide dibuat singkat dan konsisten.
- Hormati `prefers-reduced-motion`: kurangi/nonaktifkan parallax, reveal, dan auto-slide bila pengguna memilih pengurangan gerak.
- Jangan mengandalkan animasi untuk menyampaikan status lunas/belum lunas.
- Batasi penggunaan listener scroll yang berat; utamakan CSS dan observer yang efisien.

## 9. Privasi dan akses publik

- Route publik harus hanya menyediakan operasi baca; jangan membuka route tambah, ubah, hapus, pencatatan pembayaran, atau pengaturan kas.
- Route aplikasi yang saat ini ada dibungkus middleware `auth`; dashboard publik memerlukan route dan controller/query baca-saja yang eksplisit.
- Jangan tampilkan nomor telepon, catatan internal, atau informasi pribadi anggota secara default.
- Tinjau apakah nama/foto dan status pembayaran per bulan boleh dipublikasikan. Status pembayaran adalah informasi keuangan anggota; minta persetujuan/kebijakan organisasi dan pertimbangkan pilihan privasi sebelum menampilkan identitas beserta statusnya secara terbuka.
- Batasi kolom yang diserialisasi ke tampilan publik; jangan mengirim data privat ke HTML/JavaScript lalu hanya menyembunyikannya di UI.
- Terapkan validasi parameter filter, batas hasil, dan caching yang sesuai tanpa menampilkan data usang secara menyesatkan.

## 10. Responsivitas dan aksesibilitas

- Layout harus berfungsi pada ponsel, tablet, dan desktop.
- Gunakan landmark, heading berurutan, label form, focus state, dan tombol semantik.
- Panel detail anggota harus mengelola fokus dengan baik saat dibuka/ditutup dan diumumkan dengan nama yang jelas.
- Status pembayaran perlu teks/ikon selain warna.
- Pastikan tabel/daftar transaksi tetap terbaca pada layar sempit, misalnya dengan tampilan list responsif.
- Periksa kontras warna dan ukuran target sentuh.

## 11. Catatan implementasi berdasarkan kondisi proyek

Fitur/data yang telah terlihat pada kode saat ini:

- Laravel dengan Blade dan Vite.
- Model `Member`, `Payment`, `PaymentMonth`, dan `Transaction`.
- Data bulan pembayaran anggota dan data pemasukan/pengeluaran transaksi tersedia.
- Route dashboard/admin, transaksi, anggota, pembayaran, dan laporan saat ini berada dalam grup autentikasi.
- Styling saat ini mengimpor Bootstrap/AdminLTE; Tailwind belum terpasang.

Kebutuhan baru/keputusan sebelum implementasi:

- Menambahkan route publik baca-saja dan view/layout publik yang terpisah dari layout admin.
- Integrasi Tailwind ke pipeline Vite dan strategi pemisahan styling dari Bootstrap/AdminLTE.
- Sumber/model/pengelolaan data aktivitas dan galeri.
- Kebijakan publikasi nama, foto, dan status pembayaran per anggota.
- Definisi periode default, aturan perhitungan saldo, dan kebijakan cache/pembaruan laporan.

## 12. Kriteria penerimaan

- [x] Dashboard publik dapat dibuka tanpa login dan tidak menyediakan aksi administratif.
- [x] Desain menggunakan arah light blue dan Tailwind, responsif pada ponsel hingga desktop.
- [x] Pengunjung dapat mencari/memilih anggota dan melihat status pembayaran per bulan yang tercatat.
- [x] Ringkasan saldo dan daftar transaksi konsisten dengan perhitungan pemasukan/pengeluaran tanpa duplikasi iuran.
- [x] Filter periode bekerja dan hasilnya memiliki urutan yang mudah dipahami.
- [x] Aktivitas dan galeri memiliki state kosong yang layak jika belum ada data.
- [x] Carousel dapat dikendalikan manual, memiliki label aksesibel, dan auto-slide dapat dijeda/dihentikan.
- [x] Parallax, pinned section, dan reveal tidak mengganggu pembacaan, navigasi, atau mobile.
- [x] `prefers-reduced-motion` dihormati.
- [x] Data privat tidak dikirim atau ditampilkan pada endpoint publik.
- [x] Status pembayaran dapat dipahami tanpa bergantung hanya pada warna.

## 13. Catatan implementasi

### Route (semua `GET`, tanpa middleware `auth`, throttle 120/menit)

| Nama route | URL | Kegunaan |
| --- | --- | --- |
| `public.home` | `/` | Halaman utama yang tampil langsung saat situs dibuka (tanpa login) |
| `public.dashboard` | `/publik` | Alias halaman utama; `?partial=members` mengembalikan potongan daftar anggota (dipakai filter asinkron) |
| `public.members.show` | `/publik/anggota/{member}` | Halaman detail anggota; `?partial=panel` mengembalikan panel detail untuk dialog |
| `public.members.photo` | `/publik/anggota/foto/{filename}` | Foto anggota dari `storage/app/public/members` |
| `public.media` | `/publik/media/{path}` | Foto aktivitas/galeri; hanya path `activities/...` atau `gallery/...` |
| `public.qris` | `/q/{token}` | Gambar QRIS (`image/jpeg` inline). Token 44 karakter (AES-256-GCM, kunci turunan `APP_KEY`) dari `App\Services\Billing\QrisLink`; URL polos `/publik/qris` sudah dihapus dan mengembalikan 404 |

Token QRIS dienkripsi dan diautentikasi dengan AES-256-GCM memakai kunci `hash_hmac('sha256', 'qris', APP_KEY)` — tidak bisa ditebak, tidak bisa dipalsukan, dan id anggota di dalamnya tidak terbaca dari URL. Konsekuensinya: mengganti `APP_KEY` membuat semua tautan QRIS yang sudah beredar (misalnya di pesan tagihan WhatsApp) mengembalikan 404.

Panel admin tetap memerlukan login: form login ada di `/login` (route `login`), dan dashboard pengurus dipindahkan ke `/admin` (route `dashboard`). Tamu yang membuka `/admin` atau halaman kas lain diarahkan ke `/login`; pengurus yang sudah login dan membuka `/login` otomatis diarahkan ke `/admin`.

Filter yang didukung: `period` (`YYYY-MM` atau `YYYY`), `q` (pencarian nama, maks 80 karakter), `status` (`all|paid|unpaid`), `m_page`, `t_page`. Nilai tidak valid ditolak lewat validasi.

### Sumber data

- Ringkasan, rincian kas, dan status iuran dibaca dari `Payment`, `PaymentMonth`, dan `Transaction` yang sudah ada (iuran dihitung satu kali dari `payments`, pemasukan lain dari `transactions.type = income`).
- Aktivitas: model `App\Models\Activity` (tabel `activities`; kolom `title`, `summary`, `occurred_at`, `photo_path`, `is_published`).
- Galeri: model `App\Models\GalleryItem` (tabel `gallery_items`; kolom `path`, `caption`, `taken_at`, `sort_order`, `is_published`).
- File aktivitas/galeri disimpan di disk `public` pada folder `activities/` dan `gallery/`; hanya item `is_published = true` yang tampil. Pengelolaan konten saat ini melalui database/tinker karena belum ada modul admin khusus.

### Konfigurasi privasi (`config/public.php` / env `PUBLIC_*`)

- `PUBLIC_DASHBOARD_ENABLED`, `PUBLIC_SHOW_MEMBER_LIST`, `PUBLIC_SHOW_MEMBER_PHOTOS`, `PUBLIC_SHOW_PAYMENT_STATUS`
- `PUBLIC_SHOW_PAYMENT_DETAILS` (default `false`: tanggal & nominal pembayaran per bulan tidak ditampilkan)
- `PUBLIC_SHOW_NOTES` (default `false`: catatan internal tidak pernah dikirim ke HTML publik)
- Batas tampilan: `PUBLIC_PERIOD_MONTHS`, `PUBLIC_MEMBERS_PER_PAGE`, `PUBLIC_TRANSACTIONS_PER_PAGE`, `PUBLIC_ACTIVITIES_LIMIT`, `PUBLIC_GALLERY_LIMIT`

### Aset dan styling

- `resources/css/public.css` (Tailwind v4 dengan `@source` ke `views/public` dan `js/public.js`) dan `resources/js/public.js` terdaftar sebagai entri terpisah di `vite.config.js`, sehingga halaman publik tidak memuat Bootstrap/AdminLTE.
- Layout publik ada di `resources/views/public/layout.blade.php`; admin memiliki tautan "Halaman publik" di sidebar.

### Pengujian

`tests/Feature/PublicDashboardTest.php` mencakup akses tanpa login, penyembunyian data privat, perhitungan saldo tanpa duplikasi iuran, validasi & filter periode, flag `enabled`, filter/pencarian daftar anggota (partial), panel detail anggota & halaman detail, penjagaan route foto/media, serta state kosong dan penyaringan item terbit untuk aktivitas dan galeri.