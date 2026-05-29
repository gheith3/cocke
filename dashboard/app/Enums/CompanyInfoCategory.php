<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CompanyInfoCategory: string implements HasLabel
{
    case Mission   = 'mission';
    case Vision    = 'vision';
    case Values    = 'values';
    case Services  = 'services';
    case TechStack = 'tech_stack';
    case Process   = 'process';
    case Policy    = 'policy';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mission   => 'Mission',
            self::Vision    => 'Vision',
            self::Values    => 'Values',
            self::Services  => 'Services',
            self::TechStack => 'Tech Stack',
            self::Process   => 'Process',
            self::Policy    => 'Policy',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
