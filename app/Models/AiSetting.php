<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    protected $fillable = ['base_url', 'api_key', 'model', 'temperature', 'is_enabled'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'is_enabled' => 'boolean', 'temperature' => 'decimal:2'];
    }

    public static function current(): self
    {
        return static::query()->orderBy('id')->first()
            ?? static::query()->create(['temperature' => 0.20, 'is_enabled' => false]);
    }

    public function isConfigured(): bool
    {
        return $this->is_enabled && filled($this->base_url) && filled($this->api_key) && filled($this->model);
    }
}
