<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompanyInfoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            // Identity
            ['key' => 'name',        'value' => 'Fahim',                                                 'category' => null],
            ['key' => 'type',        'value' => 'AI-Led Software Development Company',                  'category' => null],
            ['key' => 'size',        'value' => 'Medium (10+ employees, AI-augmented)',                 'category' => null],
            ['key' => 'model',       'value' => 'Remote-first, AI-orchestrated, human-supervised',     'category' => null],
            ['key' => 'founded',     'value' => '2024',                                                  'category' => null],

            // Mission / Vision
            ['key' => 'mission', 'value' => 'Deliver world-class digital products by combining human creativity with AI execution speed — building faster, smarter, more reliable software than any traditional agency.', 'category' => 'mission'],
            ['key' => 'vision',  'value' => 'Be the leading AI-native software company where AI agents and human talent collaborate seamlessly across every stage of the product lifecycle.', 'category' => 'vision'],

            // Core values
            ['key' => 'value.excellence',           'value' => 'Excellence — quality is non-negotiable',                                  'category' => 'values'],
            ['key' => 'value.speed',                'value' => 'Speed — AI lets us ship in days, not months',                             'category' => 'values'],
            ['key' => 'value.transparency',         'value' => 'Transparency — clear docs, clear comms, clear deliverables',              'category' => 'values'],
            ['key' => 'value.client_first',         'value' => 'Client-First — every decision serves client success',                     'category' => 'values'],
            ['key' => 'value.continuous_learning',  'value' => 'Continuous Learning — every project improves our playbook',               'category' => 'values'],

            // Services
            ['key' => 'service.web',        'value' => 'Web Application Development (SaaS, dashboards, portals)',  'category' => 'services'],
            ['key' => 'service.mobile',     'value' => 'Mobile App Development (iOS, Android, cross-platform)',    'category' => 'services'],
            ['key' => 'service.website',    'value' => 'Website Development (corporate, landing, e-commerce)',     'category' => 'services'],
            ['key' => 'service.design',     'value' => 'UI/UX Design (research, wireframes, prototypes, design systems)', 'category' => 'services'],
            ['key' => 'service.devops',     'value' => 'DevOps & Cloud Infrastructure',                            'category' => 'services'],
            ['key' => 'service.maintenance','value' => 'Maintenance & Support (bug fixes, updates, performance)',  'category' => 'services'],
            ['key' => 'service.marketing',  'value' => 'Digital Marketing (SEO, content, social, paid)',           'category' => 'services'],
            ['key' => 'service.qa',         'value' => 'Quality Assurance (manual + automated testing)',           'category' => 'services'],

            // Tech stack
            ['key' => 'stack.frontend', 'value' => 'React, Next.js, Vue, TypeScript, Tailwind CSS',                          'category' => 'tech_stack'],
            ['key' => 'stack.backend',  'value' => 'Node.js, Python (FastAPI/Django), Go, PostgreSQL, MongoDB, Redis',       'category' => 'tech_stack'],
            ['key' => 'stack.mobile',   'value' => 'React Native, Flutter, Swift, Kotlin',                                   'category' => 'tech_stack'],
            ['key' => 'stack.devops',   'value' => 'Docker, Kubernetes, AWS/GCP/Azure, GitHub Actions, Terraform',           'category' => 'tech_stack'],
            ['key' => 'stack.design',   'value' => 'Figma, Adobe CC, Framer',                                                'category' => 'tech_stack'],
            ['key' => 'stack.pm',       'value' => 'Notion, Linear/Jira, Slack',                                             'category' => 'tech_stack'],

            // Process
            ['key' => 'process.workflow', 'value' => 'RECEIVE → ANALYZE → ROUTE → EXECUTE → REVIEW → DELIVER → LOG', 'category' => 'process'],

            // Policy / standards
            ['key' => 'policy.code_review',       'value' => 'All PRs require code review; lint+typecheck must pass; ≥80% test coverage on critical paths.', 'category' => 'policy'],
            ['key' => 'policy.client_response',   'value' => 'Acknowledge client within 24h. Weekly status report. Surface blockers immediately.',          'category' => 'policy'],
            ['key' => 'policy.security',          'value' => 'OWASP Top 10 compliance. Dependencies updated monthly. Encrypt at rest & in transit. RBAC.',  'category' => 'policy'],
            ['key' => 'policy.accessibility',     'value' => 'WCAG 2.1 AA on all UI; mobile-first responsive; <3s load time budget.',                       'category' => 'policy'],
        ];

        foreach ($rows as &$r) {
            $r['created_at'] = $now;
            $r['updated_at'] = $now;
        }

        DB::table('company_info')->upsert($rows, ['key'], ['value', 'category', 'updated_at']);
    }
}
