<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;

enum ProjectType: string implements HasLabel, HasColor, HasIcon
{
    case WebApp    = 'web_app';
    case MobileApp = 'mobile_app';
    case Website   = 'website';
    case Design    = 'design';
    case Marketing = 'marketing';
    case Infra     = 'infra';
    case Other     = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::WebApp    => 'Web App',
            self::MobileApp => 'Mobile App',
            self::Website   => 'Website',
            self::Design    => 'Design',
            self::Marketing => 'Marketing',
            self::Infra     => 'Infrastructure',
            self::Other     => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::WebApp    => 'info',
            self::MobileApp => 'primary',
            self::Website   => 'info',
            self::Design    => 'warning',
            self::Marketing => 'warning',
            self::Infra     => 'gray',
            self::Other     => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::WebApp    => 'heroicon-o-globe-alt',
            self::MobileApp => 'heroicon-o-device-phone-mobile',
            self::Website   => 'heroicon-o-window',
            self::Design    => 'heroicon-o-paint-brush',
            self::Marketing => 'heroicon-o-megaphone',
            self::Infra     => 'heroicon-o-server-stack',
            self::Other     => 'heroicon-o-rectangle-stack',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
