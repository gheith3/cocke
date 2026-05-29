<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum ContactStatus: string implements HasLabel, HasColor, HasDescription
{
    case New       = 'new';
    case Read      = 'read';
    case Replied   = 'replied';
    case Archived  = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::New      => 'New',
            self::Read     => 'Read',
            self::Replied  => 'Replied',
            self::Archived => 'Archived',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::New      => 'Submission has not been viewed yet',
            self::Read     => 'Submission has been viewed',
            self::Replied  => 'A reply has been sent to the user',
            self::Archived => 'Submission is archived',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New      => 'primary',
            self::Read     => 'info',
            self::Replied  => 'success',
            self::Archived => 'gray',
        };
    }

    public static function options(): array
    {
        return [
            self::New->value      => self::New->getLabel(),
            self::Read->value     => self::Read->getLabel(),
            self::Replied->value  => self::Replied->getLabel(),
            self::Archived->value => self::Archived->getLabel(),
        ];
    }
}
