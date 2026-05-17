<?php

namespace App\Filament\Resources\Projects\Actions;

use App\Models\Project;
use App\Services\ProjectScaffoldService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ScaffoldProjectAction
{
    /**
     * Clone all assigned stack template repos into Projects/<slug>/ and fetch
     * docs/use-instructions.md from each stack's instructions_url.
     *
     * Visible only when the project has at least one assigned stack and the
     * agent_status is still in the early phases (draft / queued / planning /
     * designing / paused). After scaffolding succeeds the project is ready
     * for agents to read docs/use-instructions.md and start building.
     */
    public static function make(string $name = 'scaffoldProject'): Action
    {
        return Action::make($name)
            ->label('Scaffold Project Folder')
            ->icon('heroicon-o-folder-plus')
            ->color('warning')
            ->visible(fn (Project $record) => $record->projectStacks()->exists()
                && in_array(
                    $record->agent_status?->value,
                    ['draft', 'queued', 'planning', 'designing', 'paused'],
                    true,
                )
            )
            ->requiresConfirmation()
            ->modalHeading('Scaffold project folder from stack templates')
            ->modalDescription(fn (Project $record) => sprintf(
                'Clones %d stack template repo(s) into Projects/%s/ and fetches use-instructions.md. Safe to re-run — existing non-empty directories are skipped.',
                $record->projectStacks()->count(),
                $record->slug,
            ))
            ->modalSubmitActionLabel('Run Scaffold')
            ->action(function (Project $record) {
                /** @var ProjectScaffoldService $svc */
                $svc = app(ProjectScaffoldService::class);

                try {
                    $report = $svc->scaffold($record);
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Scaffold failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->duration(15000)
                        ->send();
                    return;
                }

                $stacks    = count($report['stacks'] ?? []);
                $files     = count($report['files_created'] ?? []);
                $warnings  = $report['warnings'] ?? [];

                $body = "Cloned {$stacks} stack(s), wrote {$files} path(s).";
                if (! empty($warnings)) {
                    $body .= "\n\nWarnings:\n- " . implode("\n- ", array_slice($warnings, 0, 5));
                    if (count($warnings) > 5) {
                        $body .= "\n- ...and " . (count($warnings) - 5) . ' more.';
                    }
                }

                Notification::make()
                    ->title(empty($warnings) ? 'Project scaffolded' : 'Project scaffolded with warnings')
                    ->body($body)
                    ->color(empty($warnings) ? 'success' : 'warning')
                    ->duration(15000)
                    ->send();
            });
    }
}
