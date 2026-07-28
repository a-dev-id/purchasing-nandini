<?php

namespace App\Support;

final class PurchaseRequestOptions
{
    public const DRAFT = 'draft';

    public const PENDING_PURCHASING = 'pending_purchasing';

    public const NORMAL = 'normal';

    public const URGENT = 'urgent';

    /** @var array<string, string> */
    public const PURCHASE_REQUEST_STATUSES = [
        self::DRAFT => 'Draft',
        self::PENDING_PURCHASING => 'Waiting for Purchasing',
    ];

    /** @var array<string, string> */
    public const ITEM_STATUSES = [
        self::DRAFT => 'Draft',
        self::PENDING_PURCHASING => 'Waiting for Purchasing',
    ];

    /** @var array<string, string> */
    public const PRIORITIES = [
        self::NORMAL => 'Normal',
        self::URGENT => 'Urgent',
    ];

    public static function purchaseRequestStatusLabel(string $status): string
    {
        return self::PURCHASE_REQUEST_STATUSES[$status] ?? $status;
    }

    public static function itemStatusLabel(string $status): string
    {
        return self::ITEM_STATUSES[$status] ?? $status;
    }

    public static function priorityLabel(string $priority): string
    {
        return self::PRIORITIES[$priority] ?? $priority;
    }
}
