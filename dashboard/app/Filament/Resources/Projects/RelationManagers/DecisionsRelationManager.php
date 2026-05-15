<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\DecisionStatus;
use App\Enums\Impact;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DecisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'decisions';

    protected static string|BackedEnum|null $icon = 'heroicon-o-light-bulb';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('decision')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),

                Textarea::make('rationale')
                    ->rows(3)
                    ->columnSpanFull(),

                Textarea::make('alternatives')
                    ->rows(3)
                    ->columnSpanFull(),

                TextInput::make('decided_by_role')
                    ->label('Decided by role')
                    ->maxLength(64)
                    ->placeholder('e.g. Tech-Lead'),

                Select::make('impact')
                    ->options(Impact::options())
                    ->default(Impact::Medium->value),

                Select::make('status')
                    ->options(DecisionStatus::options())
                    ->default(DecisionStatus::Active->value),

                DateTimePicker::make('decided_at')
                    ->label('Decided at')
                    ->default(now()),

                TextInput::make('task_id')
                    ->label('Related task ID')
                    ->helperText('UUID of the task this decision belongs to (optional).')
                    ->maxLength(36),

                TagsInput::make('tags')
                    ->placeholder('Add tag…')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('decision')
            ->defaultSort('decided_at', 'desc')
            ->columns([
                TextColumn::make('decision')
                    ->searchable()
                    ->wrap()
                    ->limit(70),

                TextColumn::make('decided_by_role')
                    ->label('By role')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('impact')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('rationale')
                    ->limit(50)
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('alternatives')
                    ->limit(50)
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('decided_at')
                    ->label('Date')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(DecisionStatus::options())
                    ->multiple(),

                SelectFilter::make('impact')
                    ->options(Impact::options())
                    ->multiple(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
