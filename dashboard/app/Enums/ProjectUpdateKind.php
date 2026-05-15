<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum ProjectUpdateKind: string implements HasLabel, HasColor, HasIcon
{
    case Design        = 'design';
    case Content       = 'content';
    case Security      = 'security';
    case Bug           = 'bug';
    case Feature       = 'feature';
    case Copy          = 'copy';
    case Seo           = 'seo';
    case Performance   = 'performance';
    case Accessibility = 'accessibility';
    case Infra         = 'infra';
    case Marketing     = 'marketing';
    case Feedback      = 'feedback';
    case Other         = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Design        => 'Design',
            self::Content       => 'Content',
            self::Security      => 'Security',
            self::Bug           => 'Bug',
            self::Feature       => 'Feature',
            self::Copy          => 'Copy',
            self::Seo           => 'SEO',
            self::Performance   => 'Performance',
            self::Accessibility => 'Accessibility',
            self::Infra         => 'Infrastructure',
            self::Marketing     => 'Marketing',
            self::Feedback      => 'General Feedback',
            self::Other         => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Design, self::Copy        => 'info',
            self::Content, self::Marketing  => 'warning',
            self::Security, self::Bug       => 'danger',
            self::Feature                   => 'success',
            self::Seo, self::Performance,
            self::Accessibility             => 'primary',
            self::Infra                     => 'gray',
            self::Feedback, self::Other     => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Design        => 'heroicon-o-paint-brush',
            self::Content       => 'heroicon-o-document-text',
            self::Security      => 'heroicon-o-shield-check',
            self::Bug           => 'heroicon-o-bug-ant',
            self::Feature       => 'heroicon-o-sparkles',
            self::Copy          => 'heroicon-o-pencil',
            self::Seo           => 'heroicon-o-magnifying-glass',
            self::Performance   => 'heroicon-o-bolt',
            self::Accessibility => 'heroicon-o-eye',
            self::Infra         => 'heroicon-o-server',
            self::Marketing     => 'heroicon-o-megaphone',
            self::Feedback      => 'heroicon-o-chat-bubble-left-right',
            self::Other         => 'heroicon-o-ellipsis-horizontal',
        };
    }

    /**
     * Default role recommendation for this kind. The Project-Manager will
     * usually accept this but can override.
     */
    public function suggestedRole(): string
    {
        return match ($this) {
            self::Design        => 'UI-UX-Designer',
            self::Content       => 'Content-Writer',
            self::Security      => 'Security-Engineer',
            self::Bug           => 'QA-Engineer',
            self::Feature       => 'Product-Manager',
            self::Copy          => 'Content-Writer',
            self::Seo           => 'SEO-Specialist',
            self::Performance   => 'Tech-Lead',
            self::Accessibility => 'Frontend-Developer',
            self::Infra         => 'DevOps-Engineer',
            self::Marketing     => 'Marketing-Manager',
            self::Feedback      => 'Project-Manager',
            self::Other         => 'Project-Manager',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->getLabel();
        }
        return $out;
    }
}
