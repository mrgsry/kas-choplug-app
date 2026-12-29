<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PaymentImportController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AiPdfController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserLevelController;
use App\Http\Controllers\ProfileController;

// Dashboard publik baca-saja (tanpa login). Hanya route GET, tidak ada aksi administratif.
// Halaman publik tampil langsung di root agar pengunjung tidak perlu membuka /publik.
Route::get('/', [PublicDashboardController::class, 'index'])
    ->middleware('throttle:120,1')
    ->name('public.home');

Route::prefix('publik')->name('public.')->middleware('throttle:120,1')->group(function () {
    Route::get('/', [PublicDashboardController::class, 'index'])->name('dashboard');
    Route::get('/anggota/foto/{filename}', [PublicDashboardController::class, 'photo'])->name('members.photo');
    Route::get('/anggota/{member}', [PublicDashboardController::class, 'member'])->whereNumber('member')->name('members.show');
    Route::get('/media/{path}', [PublicDashboardController::class, 'media'])->where('path', '.*')->name('media');
});

// Gambar QRIS hanya dilayani lewat token terenkripsi; tidak ada URL polos /publik/qris.
Route::get('/q/{token}', [BillingController::class, 'qris'])
    ->where('token', '[A-Za-z0-9_-]{40,255}')
    ->middleware('throttle:120,1')
    ->name('public.qris');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // Profil sendiri sengaja di luar module.access agar semua level bisa mengganti foto.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo/{filename}', [ProfileController::class, 'photo'])
        ->where('filename', '[A-Za-z0-9_-]+\.(webp|jpe?g|png)')->name('profile.photo');

    Route::middleware('module.access:dashboard')->group(function () {
        Route::get('/admin', [DashboardController::class, 'index'])->name('dashboard');
    });

    Route::middleware('module.access:reports')->group(function () {
        Route::get('/reports', [DashboardController::class, 'report'])->name('reports.index');
    });

    Route::middleware('module.access:transactions')->group(function () {
        Route::get('/transactions', [DashboardController::class, 'transactions'])->name('transactions.index');
        Route::post('/transactions', [DashboardController::class, 'storeTransaction'])->name('transactions.store');
        Route::put('/transactions/{transaction}', [DashboardController::class, 'updateTransaction'])->name('transactions.update');
        Route::delete('/transactions/{transaction}', [DashboardController::class, 'destroyTransaction'])->name('transactions.destroy');
    });

    Route::middleware('module.access:members')->group(function () {
        Route::get('/member-photos/{filename}', [DashboardController::class, 'memberPhoto'])->name('members.photo');
        Route::get('/members', [DashboardController::class, 'members'])->name('members.index');
        Route::get('/members/cards', [DashboardController::class, 'memberCards'])->name('members.cards');
        Route::get('/members/{member}/card', [DashboardController::class, 'memberCard'])->name('members.card');
        Route::post('/members', [DashboardController::class, 'storeMember'])->name('members.store');
        Route::put('/members/{member}', [DashboardController::class, 'updateMember'])->name('members.update');
        Route::delete('/members/{member}', [DashboardController::class, 'destroyMember'])->name('members.destroy');
    });
    Route::middleware('module.access:payments')->group(function () {
        Route::get('/payments', [DashboardController::class, 'payments'])->name('payments.index');
        Route::get('/payments/import/template', [PaymentImportController::class, 'template'])->name('payments.import.template');
        Route::post('/payments/import', [PaymentImportController::class, 'store'])->name('payments.import');
        Route::post('/payments', [DashboardController::class, 'storePayment'])->name('payments.store');
        Route::delete('/payments/{payment}', [DashboardController::class, 'destroyPayment'])->name('payments.destroy');
        Route::post('/members/{member}/settle', [BillingController::class, 'settle'])->name('members.settle');
    });

    Route::middleware('module.access:gallery')->group(function () {
        Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
        Route::get('/gallery/create', [GalleryController::class, 'create'])->name('gallery.create');
        Route::post('/gallery', [GalleryController::class, 'store'])->name('gallery.store');
        Route::get('/gallery/{gallery}/edit', [GalleryController::class, 'edit'])->name('gallery.edit');
        Route::put('/gallery/{gallery}', [GalleryController::class, 'update'])->name('gallery.update');
        Route::delete('/gallery/{gallery}', [GalleryController::class, 'destroy'])->name('gallery.destroy');
    });

    Route::middleware('module.access:announcements')->group(function () {
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    Route::middleware('module.access:settings')->group(function () {
        Route::get('/settings/fee', [SettingController::class, 'edit'])->name('settings.fee');
        Route::put('/settings/fee', [SettingController::class, 'updateFee'])->name('settings.fee.update');
    });
    Route::middleware('module.access:ai')->group(function () {
        Route::get('/ai', [AiController::class, 'index'])->name('ai.index');
        Route::post('/ai/profiles', [AiController::class, 'storeSettings'])->middleware('throttle:30,1')->name('ai.profiles.store');
        Route::put('/ai/profiles/{profile}', [AiController::class, 'updateSettings'])->middleware('throttle:30,1')->name('ai.profiles.update');
        Route::delete('/ai/profiles/{profile}', [AiController::class, 'destroySettings'])->middleware('throttle:30,1')->name('ai.profiles.destroy');
        Route::post('/ai/profiles/{profile}/default', [AiController::class, 'setDefaultSettings'])->middleware('throttle:30,1')->name('ai.profiles.default');
        Route::post('/ai/models', [AiController::class, 'models'])->middleware('throttle:20,1')->name('ai.models');
        Route::post('/ai/chat', [AiController::class, 'chat'])->middleware('throttle:30,1')->name('ai.chat');
        Route::get('/ai/messages/{message}/pdf', [AiPdfController::class, 'download'])->middleware('throttle:30,1')->name('ai.messages.pdf');
        Route::get('/ai/conversations/{conversation}', [AiController::class, 'showConversation'])->name('ai.conversations.show');
        Route::delete('/ai/conversations/{conversation}', [AiController::class, 'destroyConversation'])->name('ai.conversations.destroy');
    });

    Route::middleware('module.access:users')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/users/levels', [UserLevelController::class, 'index'])->name('users.levels.index');
        Route::get('/users/levels/create', [UserLevelController::class, 'create'])->name('users.levels.create');
        Route::post('/users/levels', [UserLevelController::class, 'store'])->name('users.levels.store');
        Route::get('/users/levels/{level}/edit', [UserLevelController::class, 'edit'])->name('users.levels.edit');
        Route::put('/users/levels/{level}', [UserLevelController::class, 'update'])->name('users.levels.update');
        Route::delete('/users/levels/{level}', [UserLevelController::class, 'destroy'])->name('users.levels.destroy');
    });
});
