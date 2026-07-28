<?php

namespace App\Models;

use Database\Factories\PrMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['purchase_request_id', 'user_id', 'message'])]
class PrMessage extends Model
{
    /** @use HasFactory<PrMessageFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
