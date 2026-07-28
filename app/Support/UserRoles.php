<?php

namespace App\Support;

final class UserRoles
{
    public const REQUESTER = 'requester';

    public const PURCHASING = 'purchasing';

    public const COST_CONTROL = 'cost_control';

    public const GENERAL_MANAGER = 'general_manager';

    public const OWNER_REPRESENTATIVE = 'owner_representative';

    public const FINANCIAL_CONTROLLER = 'financial_controller';

    public const ADMINISTRATOR = 'administrator';

    /** @var array<string, string> */
    public const LABELS = [
        self::REQUESTER => 'Requester',
        self::PURCHASING => 'Purchasing',
        self::COST_CONTROL => 'Cost Control',
        self::GENERAL_MANAGER => 'General Manager',
        self::OWNER_REPRESENTATIVE => 'Owner Representative',
        self::FINANCIAL_CONTROLLER => 'Financial Controller',
        self::ADMINISTRATOR => 'Administrator',
    ];

    /** @return list<string> */
    public static function values(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(string $role): string
    {
        return self::LABELS[$role] ?? $role;
    }
}
