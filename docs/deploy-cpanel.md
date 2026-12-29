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
5. Upload isi `docroot/public_html/` dari kit (`index.php` + `.htaccess`) ke `/home/sipusaka/public_html/choplug.hnetdev.web.id/`.
6. Upload `__setup.php`, `__symlink.php`, `__check.php` (dari kit) ke `/home/sipusaka/public_html/choplug.hnetdev.web.id/`.
7. Jalankan berurutan lewat browser (`?token=<TOKEN>`): `clear` → `key` (sekali, bila `APP_KEY` kosong) → `status` → `migrate` → `link` → `config` → `route` → `view`.
8. `__check.php?token=<TOKEN>` → semua baris `OK`.
9. `__symlink.php?token=<TOKEN>` → semua baris `OK` (aset + `public/storage` tertaut ke docroot).
10. `__setup.php?token=<TOKEN>&action=cleanup` → ketiga script kit terhapus. `<url>/__setup.php` harus **404**.

## 4. Menghubungkan GitHub

1. cPanel → **Git™ Version Control** → **Create**:
   - Clone URL: `https://github.com/mrgsry/kas-choplug-app.git`
   - Repository Path: `/home/sipusaka/repositories/kas-choplug-app`
   - Branch: `main`
   - Repo private: pakai `https://<user>:<token>@github.com/mrgsry/kas-choplug-app.git` (PAT GitHub) atau tambahkan deploy key.
2. Setelah clone sukses, klik **Manage** → **Deploy HEAD Commit**.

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

## 7. Batasan

- Deploy memakai `cp -R`, bukan sinkronisasi: file yang dihapus dari git tetap ada di server — hapus manual.
- Tidak menjalankan `composer install`, `npm install`, atau migrasi. Jalankan migrasi non-destruktif lewat `__setup.php` (upload ulang dari kit) bila perlu.
- Tidak ada `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di kit maupun di `cpanel.yml`.
- `__setup.php` / `__symlink.php` / `__check.php` harus dihapus (`action=cleanup`) setelah selesai dipakai.

## 8. Troubleshooting

| Gejala | Perbaikan |
|---|---|
| 500 setelah deploy | upload ulang `__setup.php`, buka `?action=logtail` |
| 500 "Please provide a valid cache path" | buat `storage/framework/{cache,cache/data,sessions,views}` + `storage/logs` → 775 |
| 503 dari stub docroot | `<APP>/public/index.php` belum ada → cek `DEPLOYPATH` di `cpanel.yml` |
| Deploy gagal "are the same file" | `Repository Path` = `DEPLOYPATH` → clone ke folder lain, mis. `repositories/kas-choplug-app` |
| CSS/JS 404 | `public/build` belum ada di server → build & upload, atau commit ke repo |
| Gambar 404 | jalankan `__symlink.php`, atau `&mode=copy` bila `symlink()` diblokir hosting |
| 419 Page Expired | `SESSION_SECURE_COOKIE=true` sebelum HTTPS aktif → set `false`, lalu `clear` → `config` → `route` |
| Login lalu ter-logout | `SESSION_DOMAIN=null`, bukan `.domain.com` |
