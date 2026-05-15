<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum ProjectUpdateStatus: string implements HasLabel, HasColor, HasIcon
{
    case Pending    = 'pending';
    case Converting = 'converting';
    case Converted  = 'converted';
    case InProgress = 'in_progress';
    case Done       = 'done';
    case Deferred   = 'deferred';
    case Cancelled  = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending    => 'Pending Review',
            self::Converting => 'PM Converting',
            self::Converted  => 'Tasks Created',
            self::InProgress => 'Work In Progress',
            self::Done       => 'Done',
            self::Deferred   => 'Deferred',
            self::Cancelled  => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending    => 'warning',
            self::Converting => 'info',
            self::Converted  => 'primary',
            self::InProgress => 'info',
            self::Done       => 'success',
            self::Deferred   => 'gray',
            self::Cancelled  => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Pending    => 'heroicon-o-inbox-arrow-down',
            self::Converting => 'heroicon-o-arrow-path',
            self::Converted  => 'heroicon-o-document-check',
            self::InProgress => 'heroicon-o-play',
            self::Done       => 'heroicon-o-check-circle',
            self::Deferred   => 'heroicon-o-pause-circle',
            self::Cancelled  => 'heroicon-o-x-circle',
        };
    }

    /**
     * Statuses that count as "open work" — orchestrator must process these
     * and launch is blocked while any exist.
     */
    public static function openValues(): array
    {
        return [
            self::Pending->value,
            self::Converting->value,
            self::Converted->value,
            self::InProgress->value,
        ];
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->getLabel();
        }
        return $out;
    }
}
