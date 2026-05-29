<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;

enum TaskStatus: string implements HasLabel, HasColor, HasIcon
{
    case Todo       = 'todo';
    case InProgress = 'in_progress';
    case Blocked    = 'blocked';
    case Review     = 'review';
    case Completed  = 'completed';
    case Cancelled  = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Todo       => 'To Do',
            self::InProgress => 'In Progress',
            self::Blocked    => 'Blocked',
            self::Review     => 'In Review',
            self::Completed  => 'Completed',
            self::Cancelled  => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Todo       => 'gray',
            self::InProgress => 'info',
            self::Blocked    => 'danger',
            self::Review     => 'warning',
            self::Completed  => 'success',
            self::Cancelled  => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Todo       => 'heroicon-o-clock',
            self::InProgress => 'heroicon-o-play',
            self::Blocked    => 'heroicon-o-no-symbol',
            self::Review     => 'heroicon-o-eye',
            self::Completed  => 'heroicon-o-check-circle',
            self::Cancelled  => 'heroicon-o-x-circle',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }

    public static function active(): array
    {
        return [self::Todo->value, self::InProgress->value, self::Blocked->value, self::Review->value];
    }
}
