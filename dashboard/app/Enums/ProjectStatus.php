<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum ProjectStatus: string implements HasLabel, HasColor
{
    case Planning    = 'planning';
    case Discovery   = 'discovery';
    case Design      = 'design';
    case Development = 'development';
    case Testing     = 'testing';
    case Deployment  = 'deployment';
    case Launched    = 'launched';
    case Maintenance = 'maintenance';
    case Archived    = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::Planning    => 'Planning',
            self::Discovery   => 'Discovery',
            self::Design      => 'Design',
            self::Development => 'Development',
            self::Testing     => 'Testing',
            self::Deployment  => 'Deployment',
            self::Launched    => 'Launched',
            self::Maintenance => 'Maintenance',
            self::Archived    => 'Archived',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Planning,
            self::Discovery   => 'gray',
            self::Design,
            self::Development => 'info',
            self::Testing,
            self::Deployment  => 'warning',
            self::Launched    => 'success',
            self::Maintenance => 'info',
            self::Archived    => 'gray',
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
            self::Planning->value, self::Discovery->value, self::Design->value,
            self::Development->value, self::Testing->value, self::Deployment->value,
        ];
    }
}
