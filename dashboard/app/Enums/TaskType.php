<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum TaskType: string implements HasLabel, HasColor
{
    case Feature  = 'feature';
    case Bug      = 'bug';
    case Design   = 'design';
    case Content  = 'content';
    case Infra    = 'infra';
    case Research = 'research';
    case Review   = 'review';
    case Other    = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Feature  => 'Feature',
            self::Bug      => 'Bug',
            self::Design   => 'Design',
            self::Content  => 'Content',
            self::Infra    => 'Infrastructure',
            self::Research => 'Research',
            self::Review   => 'Review',
            self::Other    => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Feature  => 'success',
            self::Bug      => 'danger',
            self::Design   => 'info',
            self::Content  => 'warning',
            self::Infra    => 'gray',
            self::Research => 'info',
            self::Review   => 'warning',
            self::Other    => 'gray',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
