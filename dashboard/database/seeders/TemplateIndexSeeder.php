<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TemplateIndexSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $templates = [
            [
                'name'        => 'Product Requirements Document (PRD)',
                'type'        => 'product',
                'file_path'   => 'Templates/documents/product/prd-template.md',
                'description' => 'Standard PRD for new features and projects. Owned by Product Manager.',
                'tags'        => ['prd', 'product', 'requirements', 'planning'],
            ],
            [
                'name'        => 'Technical Specification',
                'type'        => 'engineering',
                'file_path'   => 'Templates/documents/engineering/tech-spec-template.md',
                'description' => 'Architecture & implementation plan. Owned by Tech Lead / CTO.',
                'tags'        => ['tech-spec', 'architecture', 'engineering'],
            ],
            [
                'name'        => 'Code Review Checklist',
                'type'        => 'engineering',
                'file_path'   => 'Templates/documents/engineering/code-review-template.md',
                'description' => 'Standard PR review checklist used by all engineers.',
                'tags'        => ['code-review', 'engineering', 'quality'],
            ],
            [
                'name'        => 'Design Brief',
                'type'        => 'design',
                'file_path'   => 'Templates/documents/design/design-brief-template.md',
                'description' => 'Brief for UI/UX work. Owned by Designer + PM.',
                'tags'        => ['design', 'ui', 'ux', 'brief'],
            ],
            [
                'name'        => 'QA Test Plan',
                'type'        => 'qa',
                'file_path'   => 'Templates/documents/qa/qa-test-plan-template.md',
                'description' => 'Test plan template for QA Engineer.',
                'tags'        => ['qa', 'testing', 'test-plan'],
            ],
            [
                'name'        => 'Bug Report',
                'type'        => 'qa',
                'file_path'   => 'Templates/documents/qa/bug-report-template.md',
                'description' => 'Standardized bug report used by QA & Support.',
                'tags'        => ['bug', 'qa', 'support'],
            ],
            [
                'name'        => 'Client Intake Form',
                'type'        => 'sales',
                'file_path'   => 'Templates/documents/sales/client-intake-template.md',
                'description' => 'Used at first contact with new clients. Owned by CEO/PM.',
                'tags'        => ['client', 'intake', 'sales'],
            ],
            [
                'name'        => 'Weekly Status Report',
                'type'        => 'management',
                'file_path'   => 'Templates/documents/management/weekly-status-template.md',
                'description' => 'Weekly project status sent to clients & internal stakeholders.',
                'tags'        => ['status', 'report', 'pm'],
            ],
            [
                'name'        => 'Retrospective',
                'type'        => 'management',
                'file_path'   => 'Templates/documents/management/retrospective-template.md',
                'description' => 'Post-project retrospective. Captures lessons for Qdrant.',
                'tags'        => ['retro', 'lessons', 'pm'],
            ],
            [
                'name'        => 'Deployment Runbook',
                'type'        => 'sop',
                'file_path'   => 'Templates/sop/workflows/deployment-runbook-template.md',
                'description' => 'Steps for safe production deployment. Owned by DevOps.',
                'tags'        => ['devops', 'deployment', 'runbook'],
            ],
        ];

        $rows = array_map(function ($t) use ($now) {
            return [
                'id'           => (string) Str::uuid(),
                'name'         => $t['name'],
                'type'         => $t['type'],
                'file_path'    => $t['file_path'],
                'description'  => $t['description'],
                'tags'         => json_encode($t['tags']),
                'usage_count'  => 0,
                'last_used_at' => null,
                'created_at'   => $now,
                'updated_at'   => $now,
                'deleted_at'   => null,
            ];
        }, $templates);

        // Upsert by name (unique-ish business key)
        foreach ($rows as $row) {
            $exists = DB::table('templates_index')->where('name', $row['name'])->exists();
            if (! $exists) {
                DB::table('templates_index')->insert($row);
            } else {
                DB::table('templates_index')
                    ->where('name', $row['name'])
                    ->update([
                        'type'        => $row['type'],
                        'file_path'   => $row['file_path'],
                        'description' => $row['description'],
                        'tags'        => $row['tags'],
                        'updated_at'  => $now,
                    ]);
            }
        }
    }
}
