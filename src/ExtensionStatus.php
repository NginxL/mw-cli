<?php

declare(strict_types=1);

namespace MwCli;

/**
 * Whether an extension or skin is loaded (active) or only installed (inactive).
 */
enum ExtensionStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    /**
     * The --status option, or null if it's left out.
     *
     * @param array<string,string|bool> $assocArgs
     */
    public static function fromOption(array $assocArgs): ?self
    {
        $status = $assocArgs['status'] ?? null;
        if ($status === null) {
            return null;
        }
        $statuses = implode(', ', array_column(self::cases(), 'value'));
        return self::tryFrom((string) $status)
            ?? Runner::error("Invalid status '$status'. Use one of: $statuses.");
    }
}
