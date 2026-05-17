<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum StackCategory: string implements HasLabel, HasColor, HasIcon
{
    case ApiBackend = 'api_backend';
    case Dashboard = 'dashboard';
    case ApiWithDashboard = 'api_with_dashboard';
    case WebFrontend = 'web_frontend';
    case MobileApp = 'mobile_app';
    case DesktopApp = 'desktop_app';
    case Fullstack = 'fullstack';
    case Cli = 'cli';
    case Library = 'library';
    case Infra = 'infra';

    public function getLabel(): string
    {
        return match ($this) {
            self::ApiBackend        => 'API / Backend',
            self::Dashboard         => 'Admin Dashboard',
            self::ApiWithDashboard  => 'API + Admin Dashboard',
            self::WebFrontend       => 'Web Frontend',
            self::MobileApp         => 'Mobile App',
            self::DesktopApp        => 'Desktop App',
            self::Fullstack         => 'Fullstack',
            self::Cli               => 'CLI Tool',
            self::Library           => 'Library / SDK',
            self::Infra             => 'Infrastructure',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::ApiBackend        => 'info',
            self::Dashboard         => 'primary',
            self::ApiWithDashboard  => 'indigo',
            self::WebFrontend       => 'success',
            self::MobileApp         => 'warning',
            self::DesktopApp        => 'gray',
            self::Fullstack         => 'purple',
            self::Cli               => 'slate',
            self::Library           => 'cyan',
            self::Infra             => 'rose',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::ApiBackend        => 'heroicon-o-server-stack',
            self::Dashboard         => 'heroicon-o-rectangle-group',
            self::ApiWithDashboard  => 'heroicon-o-server',
            self::WebFrontend       => 'heroicon-o-globe-alt',
            self::MobileApp         => 'heroicon-o-device-phone-mobile',
            self::DesktopApp        => 'heroicon-o-computer-desktop',
            self::Fullstack         => 'heroicon-o-squares-2x2',
            self::Cli               => 'heroicon-o-command-line',
            self::Library           => 'heroicon-o-cube',
            self::Infra             => 'heroicon-o-cog-6-tooth',
        };
    }
}
