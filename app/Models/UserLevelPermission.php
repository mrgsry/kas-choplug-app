<?php

namespace App\Models;

use App\Enums\ModuleAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLevelPermission extends Model
{
    protected $fillable = [
        'user_level_id',
        'module',
        'access',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access' => ModuleAccess::class,
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(UserLevel::class, 'user_level_id');
    }
}
