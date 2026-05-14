<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;

enum TaskEventType: string implements HasLabel, HasColor, HasIcon
{
    case Created         = 'created';
    case Started         = 'started';
    case StatusChanged   = 'status_changed';
    case Blocked         = 'blocked';
    case Unblocked       = 'unblocked';
    case Handoff         = 'handoff';
    case ReviewRequested = 'review_requested';
    case ReviewPassed    = 'review_passed';
    case ReviewFailed    = 'review_failed';
    case Completed       = 'completed';
    case Cancelled       = 'cancelled';
    case Reopened        = 'reopened';

    public function getLabel(): string
    {
        return match ($this) {
            self::Created         => 'Created',
            self::Started         => 'Started',
            self::StatusChanged   => 'Status changed',
            self::Blocked         => 'Blocked',
            self::Unblocked       => 'Unblocked',
            self::Handoff         => 'Handoff',
            self::ReviewRequested => 'Review requested',
            self::ReviewPassed    => 'Review passed',
            self::ReviewFailed    => 'Review failed',
            self::Completed       => 'Completed',
            self::Cancelled       => 'Cancelled',
            self::Reopened        => 'Reopened',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Created          => 'gray',
            self::Started          => 'info',
            self::StatusChanged    => 'gray',
            self::Blocked          => 'danger',
            self::Unblocked        => 'success',
            self::Handoff          => 'warning',
            self::ReviewRequested  => 'warning',
            self::ReviewPassed     => 'success',
            self::ReviewFailed     => 'danger',
            self::Completed        => 'success',
            self::Cancelled        => 'gray',
            self::Reopened         => 'warning',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Created          => 'heroicon-o-plus-circle',
            self::Started          => 'heroicon-o-play',
            self::StatusChanged    => 'heroicon-o-arrow-path',
            self::Blocked          => 'heroicon-o-no-symbol',
            self::Unblocked        => 'heroicon-o-check-circle',
            self::Handoff          => 'heroicon-o-arrow-right',
            self::ReviewRequested  => 'heroicon-o-eye',
            self::ReviewPassed     => 'heroicon-o-check-badge',
            self::ReviewFailed     => 'heroicon-o-x-circle',
            self::Completed        => 'heroicon-o-flag',
            self::Cancelled        => 'heroicon-o-x-mark',
            self::Reopened         => 'heroicon-o-arrow-uturn-left',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
