<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\ModuleAccess;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Route halaman awal tiap modul, dipakai untuk memilih halaman pertama
     * yang boleh dibuka pengguna setelah login.
     *
     * @var array<string, string>
     */
    private const MODULE_ROUTES = [
        'dashboard' => 'dashboard',
        'members' => 'members.index',
        'payments' => 'payments.index',
        'transactions' => 'transactions.index',
        'reports' => 'reports.index',
        'gallery' => 'gallery.index',
        'announcements' => 'announcements.index',
        'ai' => 'ai.index',
        'settings' => 'settings.fee',
        'users' => 'users.index',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'user_level_id',
        'photo_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(UserLevel::class, 'user_level_id');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path
            ? route('profile.photo', ['filename' => basename($this->photo_path)], false)
            : null;
    }

    /**
     * Label role untuk blok profil sidebar dan halaman profil.
     */
    public function roleLabel(): string
    {
        if ($this->hasFullAccess()) {
            return 'Akses penuh';
        }

        $this->loadMissing('level');

        return $this->level?->name ?? 'Level terhapus';
    }

    public function initials(int $maxWords = 2): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = '';

        foreach (array_slice($words, 0, $maxWords) as $word) {
            $letters .= mb_substr($word, 0, 1);
        }

        return $letters === '' ? '?' : mb_strtoupper($letters);
    }

    /**
     * Pengguna tanpa level (data lama) dianggap berakses penuh.
     */
    public function hasFullAccess(): bool
    {
        return $this->user_level_id === null;
    }

    public function accessFor(string $module): ModuleAccess
    {
        if ($this->hasFullAccess()) {
            return ModuleAccess::Write;
        }

        $this->loadMissing('level.permissions');

        return $this->level?->accessFor($module) ?? ModuleAccess::None;
    }

    public function canRead(string $module): bool
    {
        return $this->accessFor($module)->allowsRead();
    }

    public function canWrite(string $module): bool
    {
        return $this->accessFor($module)->allowsWrite();
    }

    public function landingRouteName(): string
    {
        foreach (self::MODULE_ROUTES as $module => $route) {
            if ($this->canRead($module)) {
                return $route;
            }
        }

        return 'dashboard';
    }
}
