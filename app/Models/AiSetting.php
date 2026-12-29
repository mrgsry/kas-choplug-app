<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AiSetting extends Model
{
    public const DEFAULT_NAME = 'Profil Utama';

    protected $fillable = ['name', 'base_url', 'api_key', 'model', 'temperature', 'is_enabled', 'is_default'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'temperature' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return static::query()->where('is_default', true)->orderBy('id')->first()
            ?? static::query()->orderBy('id')->first()
            ?? static::query()->create([
                'name' => self::DEFAULT_NAME,
                'temperature' => 0.20,
                'is_enabled' => false,
                'is_default' => true,
            ]);
    }

    /** @return Collection<int, self> */
    public static function profiles(): Collection
    {
        return static::query()->orderByDesc('is_default')->orderBy('name')->orderBy('id')->get();
    }

    public function hasKey(): bool
    {
        return filled($this->api_key);
    }

    public function isDefault(): bool
    {
        return (bool) $this->is_default;
    }

    public function isConfigured(): bool
    {
        return $this->is_enabled && filled($this->base_url) && filled($this->api_key) && filled($this->model);
    }

    public function makeDefault(): void
    {
        DB::transaction(function () {
            static::query()->whereKeyNot($this->getKey())->update(['is_default' => false]);
            $this->forceFill(['is_default' => true])->save();
        });
    }
}

