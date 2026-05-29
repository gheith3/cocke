<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\ReviewType;
use App\Enums\ReviewVerdict;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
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

class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $title = 'Reviews';

    protected static string|BackedEnum|null $icon = 'heroicon-o-magnifying-glass-circle';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reviewer_role')
                    ->label('Reviewer role')
                    ->required()
                    ->maxLength(64)
                    ->placeholder('e.g. Tech-Lead'),

                Select::make('review_type')
                    ->label('Type')
                    ->options(ReviewType::options())
                    ->required(),

                Select::make('verdict')
                    ->options(ReviewVerdict::options())
                    ->required(),

                TextInput::make('severity')
                    ->maxLength(32)
                    ->placeholder('e.g. minor, major, critical'),

                DateTimePicker::make('reviewed_at')
                    ->label('Reviewed at')
                    ->default(now()),

                Textarea::make('feedback')
                    ->rows(4)
                    ->columnSpanFull(),

                TagsInput::make('checklist')
                    ->placeholder('Add checklist item…')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reviewer_role')
            ->defaultSort('reviewed_at', 'desc')
            ->columns([
                TextColumn::make('task.title')
                    ->label('Task')
                    ->searchable()
                    ->limit(40)
                    ->wrap(),

                TextColumn::make('reviewer_role')
                    ->label('Reviewer')
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('review_type')
                    ->label('Type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('verdict')
                    ->badge()
                    ->sortable(),

                TextColumn::make('severity')
                    ->badge()
                    ->color('warning')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('feedback')
                    ->limit(60)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('reviewed_at')
                    ->label('Reviewed')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('verdict')
                    ->options(ReviewVerdict::options())
                    ->multiple(),

                SelectFilter::make('review_type')
                    ->label('Type')
                    ->options(ReviewType::options())
                    ->multiple(),
            ])
            ->headerActions([])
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
