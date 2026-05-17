<?php

namespace App\Filament\Resources\Projects\Actions;

use App\Enums\AgentStatus;
use App\Models\Project;
use App\Services\AgentActivityBroadcaster;
use App\Services\ProjectScaffoldService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;

class StartAgentsAction
{
    /**
     * Build the "Start AI Agents" action.
     *
     * What the user sees:
     *   - The project slug, big and copyable (this is what they paste into opencode).
     *   - The full agent prompt, editable. If they save edits, the prompt is stored on
     *     the project and `agent_prompt_locked = true` so the auto-regenerator won't
     *     overwrite their version.
     *
     * What confirming does:
     *   1. Auto-scaffolds the project folder (clones all assigned stack template repos
     *      and fetches use-instructions.md). The dashboard owns this — agents never
     *      have to run scaffold manually.
     *   2. Persists any prompt edits to the project
     *   3. Flips agent_status to Queued
     *   4. Stamps started_at
     *   5. Emits `scaffold` + `status_update` activity events (broadcast over Reverb)
     */
    public static function make(string $name = 'startAgents'): Action
    {
        return Action::make($name)
            ->label('Start AI Agents')
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->visible(fn (Project $record) => in_array($record->agent_status?->value, ['draft', 'paused'], true))
            ->modalHeading('Hand this project to the AI Agents')
            ->modalDescription('Confirming will (1) clone every assigned stack template into Projects/<slug>/, (2) fetch use-instructions.md, and (3) queue the project. Then copy the slug into opencode.')
            ->modalSubmitActionLabel('Scaffold & Queue')
            ->modalWidth('4xl')
            ->fillForm(fn (Project $record) => [
                'project_slug'        => $record->slug,
                'agent_prompt'        => $record->agent_prompt ?: Project::buildAgentPrompt($record),
                'agent_prompt_locked' => (bool) $record->agent_prompt_locked,
            ])
            ->schema([
                Section::make('Paste this into opencode')
                    ->icon('heroicon-o-clipboard-document')
                    ->schema([
                        TextInput::make('project_slug')
                            ->label('Project Slug')
                            ->readOnly()
                            ->extraAttributes([
                                'class' => 'font-mono text-lg',
                                'style' => 'font-size: 1.05rem; font-weight: 600;',
                            ])
                            ->helperText('This is the only thing you need to copy. Open opencode at the company root and say: Start project: <slug>'),
                    ]),

                Section::make('Agent Prompt (what the orchestrator reads)')
                    ->icon('heroicon-o-cpu-chip')
                    ->description('Auto-generated from the project record. Edit freely — saving below will persist your changes and lock the prompt against future auto-regeneration.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Textarea::make('agent_prompt')
                            ->label('Prompt')
                            ->rows(20)
                            ->extraAttributes(['class' => 'font-mono text-xs'])
                            ->columnSpanFull(),
                        Toggle::make('agent_prompt_locked')
                            ->label('Lock prompt')
                            ->helperText('When locked, changes to the project (description, goals, etc.) will NOT regenerate this prompt automatically. Uncheck to resume auto-sync.'),
                    ]),
            ])
            ->action(function (Project $record, array $data) {
                $broadcaster = app(AgentActivityBroadcaster::class);

                // Persist any edits to the prompt FIRST so the agent reads the right thing
                $record->agent_prompt = $data['agent_prompt'] ?? $record->agent_prompt;
                $record->agent_prompt_locked = (bool) ($data['agent_prompt_locked'] ?? false);
                $record->save();

                // ─── 1. Scaffold the project folder (clone templates + fetch instructions) ───
                $scaffoldReport = null;
                $scaffoldError  = null;
                try {
                    /** @var ProjectScaffoldService $svc */
                    $svc = app(ProjectScaffoldService::class);
                    $scaffoldReport = $svc->scaffold($record);
                } catch (\Throwable $e) {
                    $scaffoldError = $e->getMessage();
                }

                if ($scaffoldError !== null) {
                    Notification::make()
                        ->title('Could not start agents — scaffold failed')
                        ->body("Scaffold error: {$scaffoldError}\n\nFix the issue (likely missing template_repo_url on a stack, or no stacks assigned) and try again. The project was NOT queued.")
                        ->danger()
                        ->persistent()
                        ->send();
                    return;
                }

                $stacksCount   = count($scaffoldReport['stacks'] ?? []);
                $filesCount    = count($scaffoldReport['files_created'] ?? []);
                $warnings      = $scaffoldReport['warnings'] ?? [];

                if ($stacksCount === 0) {
                    Notification::make()
                        ->title('Could not start agents — no stacks scaffolded')
                        ->body('No stack template repos were cloned. Check that at least one stack is assigned and has a valid template_repo_url. Warnings: ' . implode(' | ', $warnings))
                        ->danger()
                        ->persistent()
                        ->send();
                    return;
                }

                $broadcaster->emit(
                    $record,
                    'DevOps-Engineer',
                    'scaffold',
                    "Project scaffolded: {$stacksCount} stack(s) cloned, {$filesCount} path(s) written",
                    [
                        'stacks'        => $scaffoldReport['stacks'] ?? [],
                        'files_created' => $scaffoldReport['files_created'] ?? [],
                        'warnings'      => $warnings,
                    ],
                );

                // ─── 2. Queue the project for agents ───
                $record->agent_status = AgentStatus::Queued;
                if ($record->started_at === null) {
                    $record->started_at = now();
                }
                $record->save();

                $broadcaster->emit(
                    $record,
                    'system',
                    'status_update',
                    'Project queued for AI agents',
                    ['agent_status' => AgentStatus::Queued]
                );

                $notifBody = "Cloned {$stacksCount} stack(s). Open opencode and paste:  Start project: {$record->slug}";
                if (! empty($warnings)) {
                    $notifBody .= "\n\nScaffold warnings:\n- " . implode("\n- ", array_slice($warnings, 0, 5));
                }

                Notification::make()
                    ->title(empty($warnings) ? 'Scaffolded & queued for agents' : 'Scaffolded & queued (with warnings)')
                    ->body($notifBody)
                    ->color(empty($warnings) ? 'success' : 'warning')
                    ->duration(15000)
                    ->send();
            });
    }
}

