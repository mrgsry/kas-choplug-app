<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = ['payment_id', 'type', 'description', 'amount', 'occurred_at', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'occurred_at' => 'date'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}