<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $fillable = ['path', 'title', 'caption', 'taken_at', 'sort_order', 'is_published', 'show_on_hero'];

    protected function casts(): array
    {
        return ['taken_at' => 'date', 'sort_order' => 'integer', 'is_published' => 'boolean', 'show_on_hero' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->path
            ? route('public.media', ['path' => ltrim($this->path, '/')], false)
            : null;
    }
}
