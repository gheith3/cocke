<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum ReviewVerdict: string implements HasLabel, HasColor
{
    case Approved            = 'approved';
    case ApprovedWithChanges = 'approved_with_changes';
    case Rejected            = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Approved            => 'Approved',
            self::ApprovedWithChanges => 'Approved with changes',
            self::Rejected            => 'Rejected',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Approved            => 'success',
            self::ApprovedWithChanges => 'warning',
            self::Rejected            => 'danger',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
