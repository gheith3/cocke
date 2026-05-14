<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum MilestoneStatus: string implements HasLabel, HasColor
{
    case Pending    = 'pending';
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Missed     = 'missed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending    => 'Pending',
            self::InProgress => 'In Progress',
            self::Completed  => 'Completed',
            self::Missed     => 'Missed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending    => 'gray',
            self::InProgress => 'info',
            self::Completed  => 'success',
            self::Missed     => 'danger',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
