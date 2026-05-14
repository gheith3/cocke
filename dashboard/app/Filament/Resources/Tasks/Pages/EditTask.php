<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Enums\DecisionStatus;
use App\Enums\Impact;
use App\Enums\Role;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Decision;
use App\Services\QdrantMemoryService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTask extends EditRecord
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->logDecisionAction(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function logDecisionAction(): Action
    {
        return Action::make('logDecision')
            ->label('Log Decision')
            ->icon('heroicon-o-light-bulb')
            ->color('warning')
            ->modalHeading('Log a Decision for this Task')
            ->modalDescription('This creates a row in `decisions` and queues a semantic memory for Qdrant.')
            ->modalSubmitActionLabel('Log Decision')
            ->schema([
                Textarea::make('decision')
                    ->required()
                    ->rows(2)
                    ->placeholder('e.g. We will use Stripe Connect instead of building our own payouts.'),
                Textarea::make('rationale')
                    ->rows(3)
                    ->placeholder('Why this choice? What alternatives were considered?'),
                Textarea::make('alternatives')
                    ->rows(2),
                Select::make('decided_by_role')
                    ->options(Role::class)
                    ->searchable()
                    ->required(),
                Select::make('impact')
                    ->options(Impact::class)
                    ->required()
                    ->default('medium'),
            ])
            ->action(function (array $data) {
                /** @var \App\Models\Task $task */
                $task = $this->record;

                $decision = Decision::create([
                    'project_id'      => $task->project_id,
                    'task_id'         => $task->id,
                    'decision'        => $data['decision'],
                    'rationale'       => $data['rationale'] ?? null,
                    'alternatives'    => $data['alternatives'] ?? null,
                    'decided_by_role' => $data['decided_by_role'],
                    'impact'          => $data['impact'],
                    'status'          => DecisionStatus::Active->value,
                    'decided_at'      => now(),
                ]);

                app(QdrantMemoryService::class)->queueDecision(
                    decision:  $data['decision'],
                    rationale: $data['rationale'] ?? null,
                    role:      $data['decided_by_role'],
                    projectId: $task->project_id,
                    taskId:    (string) $task->id,
                    impact:    $data['impact'],
                );

                Notification::make()
                    ->title('Decision logged')
                    ->body('Saved to decisions table and queued for Qdrant ingestion.')
                    ->success()
                    ->send();
            });
    }
}
