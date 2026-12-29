# Deploy ke cPanel lewat GitHub (Git™ Version Control)

Dokumen ini menjelaskan cara menghubungkan repo `mrgsry/kas-choplug-app` (branch `main`) ke cPanel shared hosting yang **Document Root-nya terkunci di `public_html`** dan tanpa SSH.

## 1. Alur

```
GitHub (main)
   |  clone / pull
   v
/home/sipusaka/repositories/kas-choplug-app      <- repo hasil clone cPanel
   |  cpanel.yml (Deploy HEAD Commit)
   v
/home/sipusaka/choplug                           <- aplikasi Laravel (DI LUAR public_html)
   ^
   |  require '../../choplug/public/index.php'
/home/sipusaka/public_html/choplug.hnetdev.web.id/index.php   <- stub docroot dari kit
```

| | |
|---|---|
| User cPanel | `sipusaka` |
| Domain | `https://choplug.hnetdev.web.id` |
| Docroot | `/home/sipusaka/public_html/choplug.hnetdev.web.id` |
| App | `/home/sipusaka/choplug` (sudah ada, kosong) |
| Repo clone | `/home/sipusaka/repositories/kas-choplug-app` |

Semua path di `cpanel.yml` dan dokumen ini sudah disesuaikan dengan tabel di atas.

## 2. Persiapan sekali saja

1. **MultiPHP Manager** → domain → PHP 8.2. Aktifkan ekstensi: `dom, mbstring, gd, pdo_mysql, openssl, fileinfo, zip`.
2. **MySQL® Databases** → buat database + user, beri ALL PRIVILEGES.
3. Kit deploy (stub docroot, `__setup.php`, `__symlink.php`, `__check.php`, `env.production`) dibuat dengan toolkit lokal:

   ```powershell
   & 'C:\Users\Muhamad Habib\tools\laravel-cpanel-kit\bin\New-CpanelKit.ps1' -Preset kas-choplug
   ```

   Token kit ada di `README-DEPLOY.md` pada folder `out\choplug-<waktu>` — **jangan** pernah masuk repo atau chat.

## 3. Deploy pertama

`vendor/` dan `public/build` tidak dilacak git, jadi isi sekali lewat File Manager:

1. Lokal: `npm run build`, lalu kemas project:

   ```powershell
   & 'C:\Users\Muhamad Habib\tools\laravel-cpanel-kit\bin\Package-LaravelApp.ps1' -ProjectPath 'C:\xampp\htdocs\kas-choplug-app'
   ```

2. File Manager → buka `/home/sipusaka/choplug` (sudah dibuat) → upload zip → **Extract** → hapus zip.
3. Pastikan `artisan`, `app/`, `public/index.php`, `vendor/` berada di level yang sama.
4. Salin `env.production` dari kit menjadi `/home/sipusaka/choplug/.env` (permission `600`), isi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://choplug.hnetdev.web.id`, kredensial DB & mail. `SESSION_SECURE_COOKIE=true` hanya bila HTTPS sudah aktif.
5. Upload `index.php` (stub docroot), `__setup.php`, `__symlink.php`, dan `__check.php` (dari kit) ke `/home/sipusaka/public_html/choplug.hnetdev.web.id/`. **Jangan** unggah `.htaccess` dulu: file itu memuat `RewriteRule ^__(setup|symlink|check)\.php$ - [F,L]`, sehingga ketiga script kit dijawab **403** selama `.htaccess` sudah terpasang.
6. Jalankan berurutan lewat browser (`?token=<TOKEN>`): `clear` → `key` (sekali, bila `APP_KEY` kosong) → `status` → `migrate` → `link` → `config` → `route` → `view`.
7. `__check.php?token=<TOKEN>` → semua baris `OK`.
8. `__symlink.php?token=<TOKEN>` → semua baris `OK` (aset + `public/storage` tertaut ke docroot).
9. `__setup.php?token=<TOKEN>&action=cleanup` → ketiga script kit terhapus.
10. **Terakhir:** upload `.htaccess` dari kit ke `/home/sipusaka/public_html/choplug.hnetdev.web.id/`. Verifikasi: `<url>/__setup.php` harus **404**, `<url>/.env` dan `<url>/storage/logs/laravel.log` harus **403/404**.

## 4. Menghubungkan GitHub

> Repo ini sebaiknya **privat** (GitHub → Settings → General → Danger Zone → *Change repository visibility*), karena dokumen ini dan `cpanel.yml` memuat username cPanel, domain, dan path server. Selama masih publik, clone URL tanpa token masih jalan; setelah privat, **wajib** PAT.

1. GitHub → Settings → Developer settings → **Fine-grained token**: akses hanya repo `mrgsry/kas-choplug-app`, permission **Contents: Read-only**.
2. cPanel → **Git™ Version Control** → **Create**:
   - Clone URL: `https://<user-github>:<PAT>@github.com/mrgsry/kas-choplug-app.git`
   - Repository Path: `/home/sipusaka/repositories/kas-choplug-app`
   - Branch: `main`
3. Setelah clone sukses, klik **Manage** → **Deploy HEAD Commit**.

Catatan PAT:

- PAT tersimpan di `/home/sipusaka/repositories/kas-choplug-app/.git/config` (hanya terbaca akun cPanel Anda). Pakai *fine-grained* dan andalkan `Contents: Read-only`, bukan PAT klasik ber-scope lebar.
- **Pull or Deploy → Update from Remote** memakai PAT yang sama. Kalau PAT kedaluwarsa/dicabut, pull gagal `Authentication failed` → perbarui URL remote di **Manage → Remote** lalu ulangi.

`Repository Path` **wajib berbeda** dari `DEPLOYPATH`. Kalau keduanya sama, `cp` menolak ("are the same file") dan seluruh deploy dibatalkan.

## 5. Rilis berikutnya

```powershell
git add -A
git commit -m "feat: ..."
git push origin main
```

Lalu di cPanel: **Git™ Version Control** → repo → **Deploy HEAD Commit** (atau **Pull or Deploy** → *Update from Remote* lalu *Deploy HEAD Commit*).

Yang dikerjakan `cpanel.yml` pada setiap deploy:

- menyalin `app bootstrap config database lang resources routes` + `artisan composer.json composer.lock .env.example`;
- menyalin file `public/` yang dilacak git (`index.php`, `.htaccess`, `favicon.ico`, `robots.txt`, `images/`);
- menyalin `public/build` **hanya bila** sudah dibuild di repo;
- membuat skeleton `storage/` hanya saat folder `storage/app/public` belum ada;
- menghapus `bootstrap/cache/*.php` agar config/route/view dihitung ulang;
- `chmod 775` pada `storage/` + `bootstrap/cache/`, `chmod 600` pada `.env` bila ada.

Yang **tidak** disentuh: `.env`, `storage/` (data & log), `vendor/`, `public/build` milik server.

## 6. Aset CSS/JS (Vite)

`/public/build` ada di `.gitignore`, jadi hasil `npm run build` tidak ikut deploy. Dua pilihan:

- **Manual per rilis:** zip `public/build` lokal → upload & extract ke `/home/sipusaka/choplug/public/build`.
- **Otomatis via git:** hapus baris `/public/build` dari `.gitignore`, lalu:

  ```powershell
  npm run build
  git add .gitignore public/build
  git commit -m "chore(build): ikutkan aset vite di repo"
  git push origin main
  ```

  Setelah itu task `if [ -f public/build/manifest.json ]` di `cpanel.yml` menyalinnya setiap deploy.

## 7. Gambar: optimasi & caching

- Upload baru (galeri maks. 5 MB, foto anggota maks. 2 MB) otomatis dikonversi ke **WebP**
  (galeri ≤ 1400 px, anggota ≤ 480 px, kualitas 78) oleh `App\Services\Media\ImageOptimizer`
  memakai GD bawaan PHP — tanpa `composer require`, jadi tidak ada dependensi baru di server.
  Bila GD/WebP tidak tersedia atau file tidak bisa didekode, file asli disimpan seperti sebelumnya.
- Konversi foto ±12 MP butuh memori ±50 MB; pastikan `memory_limit` PHP di **MultiPHP INI Editor** ≥ 128M.
- Gambar lama yang sudah terlanjur besar dirapikan lewat runner Artisan ber-token dari kit:

  ```powershell
  php artisan media:optimize            # laporan saja, tidak mengubah file/data
  php artisan media:optimize --apply    # tulis .webp lalu arahkan kolom path ke .webp
  ```

  File asli **tidak** dihapus kecuali ditambah `--delete-originals`. Opsi lain:
  `--max-width=1400 --quality=78 --min-kb=200 --include-unreferenced`.
- Gambar dari `storage/app/public` (galeri, aktivitas, foto anggota) tidak dilayani web server,
  melainkan lewat route `/publik/media/...`, `/publik/anggota/foto/...`, `/member-photos/...`.
  Header `Cache-Control: public, max-age=2592000`, `ETag`, `Last-Modified`, dan balasan 304 diatur
  `App\Services\Media\MediaResponse`, jadi otomatis aktif setelah deploy.
- File statis (`/images/*`, `/build/*`) diatur `.htaccess`. Repo hanya mengirim `public/.htaccess`
  ke `<APP>/public/`, sedangkan **docroot** memakai `.htaccess` dari kit. Tambahkan blok berikut ke
  `.htaccess` docroot (kit), setelah blok `mod_rewrite`:

  ```apache
  <IfModule mod_expires.c>
      ExpiresActive On
      ExpiresByType image/webp "access plus 1 month"
      ExpiresByType image/jpeg "access plus 1 month"
      ExpiresByType image/png "access plus 1 month"
      ExpiresByType text/css "access plus 1 month"
      ExpiresByType application/javascript "access plus 1 month"
      ExpiresByType font/woff2 "access plus 1 month"
  </IfModule>

  <IfModule mod_headers.c>
      <FilesMatch "\.(webp|jpe?g|png|gif|svg|ico|css|js|woff2?)$">
          Header set Cache-Control "public, max-age=2592000"
      </FilesMatch>
      SetEnvIf Request_URI "(^|/)build/" vite_asset
      Header set Cache-Control "public, max-age=31536000, immutable" env=vite_asset
  </IfModule>
  ```

## 8. Batasan

- Deploy memakai `cp -R`, bukan sinkronisasi: file yang dihapus dari git tetap ada di server — hapus manual.
- Tidak menjalankan `composer install`, `npm install`, atau migrasi. Jalankan migrasi non-destruktif lewat `__setup.php` (upload ulang dari kit) bila perlu.
- Tidak ada `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di kit maupun di `cpanel.yml`.
- `__setup.php` / `__symlink.php` / `__check.php` harus dihapus (`action=cleanup`) setelah selesai dipakai.

## 9. Troubleshooting

| Gejala | Perbaikan |
|---|---|
| 500 setelah deploy | upload ulang `__setup.php`, buka `?action=logtail` |
| 500 "Please provide a valid cache path" | buat `storage/framework/{cache,cache/data,sessions,views}` + `storage/logs` → 775 |
| 503 dari stub docroot | `<APP>/public/index.php` belum ada → cek `DEPLOYPATH` di `cpanel.yml` |
| Deploy gagal "are the same file" | `Repository Path` = `DEPLOYPATH` → clone ke folder lain, mis. `repositories/kas-choplug-app` |
| Deploy gagal `Authentication failed` | repo privat & PAT kedaluwarsa/dicabut → perbarui remote di **Manage → Remote**, lalu *Update from Remote* |
| 403 saat buka `__setup.php` / `__symlink.php` / `__check.php` | `.htaccess` docroot sudah terpasang dan memblokir `__*.php` → hapus `.htaccess` sementara, jalankan script, pasang `.htaccess` sebagai langkah terakhir |
| Script kit balas 404 padahal token benar | "Batasi IP script kit" terisi, padahal domain di belakang Cloudflare (`REMOTE_ADDR` = IP Cloudflare) → generate kit baru dengan batas IP kosong |
| CSS/JS 404 | `public/build` belum ada di server → build & upload, atau commit ke repo |
| Gambar 404 | jalankan `__symlink.php`, atau `&mode=copy` bila `symlink()` diblokir hosting |
| 419 Page Expired | `SESSION_SECURE_COOKIE=true` sebelum HTTPS aktif → set `false`, lalu `clear` → `config` → `route` |
| Login lalu ter-logout | `SESSION_DOMAIN=null`, bukan `.domain.com` |
