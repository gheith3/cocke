<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SkillCategory: string implements HasLabel, HasColor
{
    case Crud         = 'crud';
    case Auth         = 'auth';
    case Api          = 'api';
    case UI           = 'ui';
    case Design       = 'design';
    case State        = 'state';
    case Routing      = 'routing';
    case Forms        = 'forms';
    case Testing      = 'testing';
    case Performance  = 'performance';
    case Security     = 'security';
    case Deployment   = 'deployment';
    case Git          = 'git';
    case Infra        = 'infra';
    case Integration  = 'integration';
    case Content      = 'content';
    case SEO          = 'seo';
    case Workflow     = 'workflow';

    public function getLabel(): string
    {
        return match ($this) {
            self::Crud        => 'CRUD',
            self::Auth        => 'Auth',
            self::Api         => 'API',
            self::UI          => 'UI',
            self::Design      => 'Design',
            self::State       => 'State Mgmt',
            self::Routing     => 'Routing',
            self::Forms       => 'Forms',
            self::Testing     => 'Testing',
            self::Performance => 'Performance',
            self::Security    => 'Security',
            self::Deployment  => 'Deployment',
            self::Git         => 'Git',
            self::Infra       => 'Infra',
            self::Integration => 'Integration',
            self::Content     => 'Content',
            self::SEO         => 'SEO',
            self::Workflow    => 'Workflow',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Crud, self::Api, self::Forms => 'indigo',
            self::Auth, self::Security          => 'rose',
            self::UI, self::Design              => 'amber',
            self::State, self::Routing          => 'cyan',
            self::Testing                       => 'success',
            self::Performance                   => 'fuchsia',
            self::Deployment, self::Git, self::Infra => 'gray',
            self::Integration                   => 'purple',
            self::Content, self::SEO            => 'warning',
            self::Workflow                      => 'primary',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->getLabel();
        }
        return $out;
    }
}
