<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ReviewType: string implements HasLabel
{
    case Code         = 'code';
    case Design       = 'design';
    case Content      = 'content';
    case Architecture = 'architecture';
    case Security     = 'security';

    public function getLabel(): string
    {
        return match ($this) {
            self::Code         => 'Code',
            self::Design       => 'Design',
            self::Content      => 'Content',
            self::Architecture => 'Architecture',
            self::Security     => 'Security',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
