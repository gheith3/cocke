<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;

enum Role: string implements HasLabel, HasColor, HasIcon
{
    // Executive
    case CEO = 'CEO';
    case CTO = 'CTO';
    case CFO = 'CFO';
    case COO = 'COO';

    // Engineering
    case TechLead           = 'Tech-Lead';
    case FrontendDeveloper  = 'Frontend-Developer';
    case BackendDeveloper   = 'Backend-Developer';
    case MobileDeveloper    = 'Mobile-Developer';
    case FullStackDeveloper = 'FullStack-Developer';

    // Design
    case UIUXDesigner    = 'UI-UX-Designer';
    case GraphicDesigner = 'Graphic-Designer';

    // Product
    case ProductManager = 'Product-Manager';
    case ProjectManager = 'Project-Manager';

    // QA / DevOps / Security
    case QAEngineer       = 'QA-Engineer';
    case DevOpsEngineer   = 'DevOps-Engineer';
    case SystemAdmin      = 'System-Admin';
    case SecurityEngineer = 'Security-Engineer';

    // Marketing
    case MarketingManager   = 'Marketing-Manager';
    case ContentWriter      = 'Content-Writer';
    case SEOSpecialist      = 'SEO-Specialist';
    case SocialMediaManager = 'Social-Media-Manager';

    // Support / HR
    case CustomerSupport = 'Customer-Support';
    case HRManager       = 'HR-Manager';

    public function getLabel(): string
    {
        return match ($this) {
            self::CEO => 'CEO',
            self::CTO => 'CTO',
            self::CFO => 'CFO',
            self::COO => 'COO',
            self::TechLead           => 'Tech Lead',
            self::FrontendDeveloper  => 'Frontend Developer',
            self::BackendDeveloper   => 'Backend Developer',
            self::MobileDeveloper    => 'Mobile Developer',
            self::FullStackDeveloper => 'Full-Stack Developer',
            self::UIUXDesigner       => 'UI/UX Designer',
            self::GraphicDesigner    => 'Graphic Designer',
            self::ProductManager     => 'Product Manager',
            self::ProjectManager     => 'Project Manager',
            self::QAEngineer         => 'QA Engineer',
            self::DevOpsEngineer     => 'DevOps Engineer',
            self::SystemAdmin        => 'System Admin',
            self::SecurityEngineer   => 'Security Engineer',
            self::MarketingManager   => 'Marketing Manager',
            self::ContentWriter      => 'Content Writer',
            self::SEOSpecialist      => 'SEO Specialist',
            self::SocialMediaManager => 'Social Media Manager',
            self::CustomerSupport    => 'Customer Support',
            self::HRManager          => 'HR Manager',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::CEO, self::CTO, self::CFO, self::COO => 'danger',
            self::TechLead, self::FrontendDeveloper, self::BackendDeveloper,
            self::MobileDeveloper, self::FullStackDeveloper => 'info',
            self::UIUXDesigner, self::GraphicDesigner => 'warning',
            self::ProductManager, self::ProjectManager => 'primary',
            self::QAEngineer, self::SecurityEngineer => 'success',
            self::DevOpsEngineer, self::SystemAdmin => 'gray',
            self::MarketingManager, self::ContentWriter,
            self::SEOSpecialist, self::SocialMediaManager => 'warning',
            self::CustomerSupport => 'info',
            self::HRManager => 'primary',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::CEO, self::CTO, self::CFO, self::COO => 'heroicon-o-briefcase',
            self::TechLead, self::FrontendDeveloper, self::BackendDeveloper,
            self::MobileDeveloper, self::FullStackDeveloper => 'heroicon-o-code-bracket',
            self::UIUXDesigner, self::GraphicDesigner => 'heroicon-o-paint-brush',
            self::ProductManager, self::ProjectManager => 'heroicon-o-clipboard-document-list',
            self::QAEngineer => 'heroicon-o-check-badge',
            self::DevOpsEngineer, self::SystemAdmin => 'heroicon-o-server',
            self::SecurityEngineer => 'heroicon-o-shield-check',
            self::MarketingManager, self::ContentWriter,
            self::SEOSpecialist, self::SocialMediaManager => 'heroicon-o-megaphone',
            self::CustomerSupport => 'heroicon-o-chat-bubble-left-right',
            self::HRManager => 'heroicon-o-users',
        };
    }

    public function department(): Department
    {
        return match ($this) {
            self::CEO, self::CTO, self::CFO, self::COO => Department::Executive,
            self::TechLead, self::FrontendDeveloper, self::BackendDeveloper,
            self::MobileDeveloper, self::FullStackDeveloper => Department::Engineering,
            self::UIUXDesigner, self::GraphicDesigner => Department::Design,
            self::ProductManager, self::ProjectManager => Department::Product,
            self::QAEngineer => Department::QA,
            self::DevOpsEngineer, self::SystemAdmin => Department::DevOps,
            self::SecurityEngineer => Department::Security,
            self::MarketingManager, self::ContentWriter,
            self::SEOSpecialist, self::SocialMediaManager => Department::Marketing,
            self::CustomerSupport => Department::Support,
            self::HRManager => Department::HR,
        };
    }

    public static function tryFromName(?string $value): ?self
    {
        if ($value === null) return null;
        $hit = self::tryFrom($value);
        if ($hit) return $hit;
        foreach (self::cases() as $case) {
            if (strcasecmp($case->value, $value) === 0) return $case;
        }
        return null;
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
