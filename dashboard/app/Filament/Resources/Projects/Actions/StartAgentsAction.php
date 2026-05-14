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
     *   - Persists any prompt edits to the project
     *   - Flips agent_status to Queued
     *   - Stamps started_at
     *   - Emits a `status_update` activity event (broadcast over Reverb)
     */
    public static function make(string $name = 'startAgents'): Action
    {
        return Action::make($name)
            ->label('Start AI Agents')
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->visible(fn (Project $record) => in_array($record->agent_status?->value, ['draft', 'paused'], true))
            ->modalHeading('Hand this project to the AI Agents')
            ->modalDescription('Copy the slug below and paste it into opencode. Agents fetch the rest via MCP / artisan commands. The prompt below is what they read — edit it if needed.')
            ->modalSubmitActionLabel('Mark as Queued')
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
                // Persist any edits to the prompt
                $record->agent_prompt = $data['agent_prompt'] ?? $record->agent_prompt;
                $record->agent_prompt_locked = (bool) ($data['agent_prompt_locked'] ?? false);

                $record->agent_status = AgentStatus::Queued;
                if ($record->started_at === null) {
                    $record->started_at = now();
                }
                $record->save();

                app(AgentActivityBroadcaster::class)->emit(
                    $record,
                    'system',
                    'status_update',
                    'Project queued for AI agents',
                    ['agent_status' => AgentStatus::Queued]
                );

                Notification::make()
                    ->title('Project queued for agents')
                    ->body("Open opencode and paste:  Start project: {$record->slug}")
                    ->success()
                    ->duration(10000)
                    ->send();
            });
    }
}
