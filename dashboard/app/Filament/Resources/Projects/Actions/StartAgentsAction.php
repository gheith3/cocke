<?php

namespace App\Filament\Resources\Projects\Actions;

use App\Enums\AgentStatus;
use App\Models\Project;
use App\Services\AgentActivityBroadcaster;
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
     *   1. Persists any prompt edits to the project
     *   2. Flips agent_status to Queued
     *   3. Stamps started_at
     *   4. Emits `status_update` activity event (broadcast over Reverb)
     *
     * NOTE: Scaffolding (cloning stack template repos, writing
     * docs/use-instructions.md, docs/stack.md) is performed BY the
     * DevOps-Engineer agent inside opencode — NOT by the dashboard.
     * The dashboard previously did this synchronously which caused 504
     * Gateway Timeouts on slow clones. Agents own real work.
     */
    public static function make(string $name = 'startAgents'): Action
    {
        return Action::make($name)
            ->label('Start AI Agents')
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->visible(fn (Project $record) => in_array($record->agent_status?->value, ['draft', 'paused'], true))
            ->modalHeading('Hand this project to the AI Agents')
            ->modalDescription('Confirming queues the project for the AI agents. The DevOps-Engineer agent will then scaffold the project folder by cloning the assigned stack templates. Copy the slug below into opencode.')
            ->modalSubmitActionLabel('Queue for Agents')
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

                // ─── Queue the project for agents ───
                // Scaffold is done BY the DevOps-Engineer agent, not the dashboard.
                // The dashboard only flips status and emits the event. The agent
                // will clone templates, write docs/use-instructions.md, and
                // docs/stack.md when it receives the first task.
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

                $notifBody = "Open opencode at the company root and paste:\n\nStart project: {$record->slug}\n\nThe DevOps-Engineer agent will scaffold the project folder by cloning the assigned stack templates.";

                Notification::make()
                    ->title('Project queued for AI agents')
                    ->body($notifBody)
                    ->color('success')
                    ->duration(15000)
                    ->send();
            });
    }
}

