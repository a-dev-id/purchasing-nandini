<?php

namespace App\Models;

use App\Support\PurchaseRequestOptions;
use Database\Factories\PurchaseRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['department_id', 'requester_id', 'title', 'date_needed', 'priority', 'remarks', 'status'])]
class PurchaseRequest extends Model
{
    /** @use HasFactory<PurchaseRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date_needed' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function prMessages(): HasMany
    {
        return $this->hasMany(PrMessage::class);
    }

    public function reference(): string
    {
        return 'PR-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return PurchaseRequestOptions::purchaseRequestStatusLabel($this->status);
    }

    public function priorityLabel(): string
    {
        return PurchaseRequestOptions::priorityLabel($this->priority);
    }
}
