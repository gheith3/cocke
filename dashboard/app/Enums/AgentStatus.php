<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum AgentStatus: string implements HasLabel, HasColor, HasIcon
{
    case Draft     = 'draft';
    case Queued    = 'queued';
    case Planning  = 'planning';
    case Designing = 'designing';
    case Building  = 'building';
    case Testing   = 'testing';
    case Deploying = 'deploying';
    case Launched  = 'launched';
    case Paused    = 'paused';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft     => 'Draft',
            self::Queued    => 'Queued for Agents',
            self::Planning  => 'Planning',
            self::Designing => 'Designing',
            self::Building  => 'Building',
            self::Testing   => 'Testing',
            self::Deploying => 'Deploying',
            self::Launched  => 'Launched',
            self::Paused    => 'Paused',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft     => 'gray',
            self::Queued    => 'warning',
            self::Planning  => 'info',
            self::Designing => 'purple',
            self::Building  => 'info',
            self::Testing   => 'warning',
            self::Deploying => 'warning',
            self::Launched  => 'success',
            self::Paused    => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Draft     => 'heroicon-o-document',
            self::Queued    => 'heroicon-o-queue-list',
            self::Planning  => 'heroicon-o-light-bulb',
            self::Designing => 'heroicon-o-paint-brush',
            self::Building  => 'heroicon-o-wrench-screwdriver',
            self::Testing   => 'heroicon-o-beaker',
            self::Deploying => 'heroicon-o-rocket-launch',
            self::Launched  => 'heroicon-o-check-badge',
            self::Paused    => 'heroicon-o-pause-circle',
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
        return [
            self::Queued->value, self::Planning->value, self::Designing->value,
            self::Building->value, self::Testing->value, self::Deploying->value,
        ];
    }
}
