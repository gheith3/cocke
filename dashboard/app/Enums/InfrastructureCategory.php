<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum InfrastructureCategory: string implements HasLabel, HasColor, HasIcon
{
    case Database = 'database';
    case Cache = 'cache';
    case Storage = 'storage';
    case Queue = 'queue';
    case Search = 'search';
    case Mail = 'mail';
    case Monitoring = 'monitoring';
    case VectorDb = 'vector_db';
    case Realtime = 'realtime';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Database   => 'Database',
            self::Cache      => 'Cache',
            self::Storage    => 'Object Storage',
            self::Queue      => 'Message Queue',
            self::Search     => 'Search Engine',
            self::Mail       => 'Mail Server',
            self::Monitoring => 'Monitoring',
            self::VectorDb   => 'Vector Database',
            self::Realtime   => 'Realtime / WebSockets',
            self::Other      => 'Other',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Database   => 'info',
            self::Cache      => 'rose',
            self::Storage    => 'amber',
            self::Queue      => 'purple',
            self::Search     => 'cyan',
            self::Mail       => 'gray',
            self::Monitoring => 'success',
            self::VectorDb   => 'fuchsia',
            self::Realtime   => 'warning',
            self::Other      => 'slate',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Database   => 'heroicon-o-circle-stack',
            self::Cache      => 'heroicon-o-bolt',
            self::Storage    => 'heroicon-o-archive-box',
            self::Queue      => 'heroicon-o-queue-list',
            self::Search     => 'heroicon-o-magnifying-glass',
            self::Mail       => 'heroicon-o-envelope',
            self::Monitoring => 'heroicon-o-chart-bar',
            self::VectorDb   => 'heroicon-o-sparkles',
            self::Realtime   => 'heroicon-o-signal',
            self::Other      => 'heroicon-o-puzzle-piece',
        };
    }
}
