<?php

namespace App\Models;

use App\Enums\ModuleAccess;
use Database\Factories\UserLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserLevel extends Model
{
    /** @use HasFactory<UserLevelFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function permissions(): HasMany
    {
        return $this->hasMany(UserLevelPermission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function accessFor(string $module): ModuleAccess
    {
        $permission = $this->permissions->firstWhere('module', $module);

        return $permission?->access ?? ModuleAccess::None;
    }

    public function grantsWrite(string $module): bool
    {
        return $this->accessFor($module)->allowsWrite();
    }

    /**
     * Ringkasan jumlah modul per tingkat akses, dipakai di tabel level.
     *
     * @return array{write: int, read: int, none: int}
     */
    public function moduleSummary(): array
    {
        $summary = ['write' => 0, 'read' => 0, 'none' => 0];

        foreach (array_keys(config('modules', [])) as $module) {
            $summary[$this->accessFor($module)->value]++;
        }

        return $summary;
    }

    /**
     * Level bawaan Administrator; dipakai seeder dan factory pengguna.
     */
    public static function administrator(): self
    {
        $level = static::query()->firstOrCreate(
            ['slug' => 'administrator'],
            ['name' => 'Administrator', 'description' => 'Akses penuh ke seluruh modul.'],
        );

        foreach (array_keys(config('modules', [])) as $module) {
            $level->permissions()->updateOrCreate(
                ['module' => $module],
                ['access' => ModuleAccess::Write->value],
            );
        }

        return $level;
    }
}
