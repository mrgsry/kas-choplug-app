<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['title', 'summary', 'occurred_at', 'photo_path', 'is_published'];

    protected function casts(): array
    {
        return ['occurred_at' => 'date', 'is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path
            ? route('public.media', ['path' => ltrim($this->photo_path, '/')], false)
            : null;
    }
}
