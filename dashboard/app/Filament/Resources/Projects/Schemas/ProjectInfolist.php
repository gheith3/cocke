<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Models\Project;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
        ->columns(1)
            ->components([
                Section::make('Project')
                    ->icon('heroicon-o-identification')
                    ->columns(4)
                    ->components([
                        TextEntry::make('name')
                            ->weight('bold')
                            ->columnSpan(2),
                        TextEntry::make('slug')
                            ->badge()
                            ->color('gray')
                            ->copyable()
                            ->copyMessage('Slug copied'),
                        TextEntry::make('client.name')
                            ->label('Client')
                            ->url(fn ($record) => $record->client_id
                                ? route('filament.admin.resources.clients.view', $record->client_id)
                                : null),
                        TextEntry::make('type')->badge()->separator(','),
                        TextEntry::make('status')->label('Lifecycle')->badge(),
                        TextEntry::make('priority')->badge(),
                        TextEntry::make('agent_status')->label('Agent Status')->badge(),
                    ]),

                Section::make('Live Agent State')
                    ->icon('heroicon-o-bolt')
                    ->columns(3)
                    ->components([
                        TextEntry::make('current_phase')
                            ->placeholder('Not started'),
                        TextEntry::make('current_role')
                            ->label('Active Role')
                            ->placeholder('—')
                            ->badge()
                            ->color('info'),
                        TextEntry::make('started_at')
                            ->label('Agents Started')
                            ->dateTime('M j, Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('completed_at')
                            ->label('Launched At')
                            ->dateTime('M j, Y H:i')
                            ->placeholder('—'),
                    ]),

                Section::make('Vision & Overview')
                    ->icon('heroicon-o-light-bulb')
                    ->collapsible()
                    ->components([
                        TextEntry::make('overview')
                            ->hiddenLabel()
                            ->placeholder('—')
                            ->prose()
                            ->columnSpanFull(),
                        TextEntry::make('vision')
                            ->placeholder('—')
                            ->prose()
                            ->columnSpanFull(),
                        TextEntry::make('target_audience')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('goals')
                            ->badge()
                            ->separator(',')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('success_criteria')
                            ->badge()
                            ->color('success')
                            ->separator(',')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('constraints')
                            ->badge()
                            ->color('warning')
                            ->separator(',')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Schedule & Budget')
                    ->icon('heroicon-o-calendar')
                    ->columns(3)
                    ->collapsible()
                    ->components([
                        TextEntry::make('start_date')->date('M j, Y')->placeholder('—'),
                        TextEntry::make('deadline')
                            ->date('M j, Y')
                            ->placeholder('—')
                            ->color(fn ($state) => $state && $state->isPast() ? 'danger' : null),
                        TextEntry::make('budget')->money('USD')->placeholder('—'),
                    ]),

                Section::make('Product Components')
                    ->description('Stacks assigned to this project. Each is cloned from a template repo during scaffold.')
                    ->icon('heroicon-o-cpu-chip')
                    ->collapsible()
                    ->components([
                        RepeatableEntry::make('projectStacks')
                            ->hiddenLabel()
                            ->placeholder('No components assigned. Add one in Edit → Tech Stack.')
                            ->schema([
                                TextEntry::make('component_name')
                                    ->label('Component')
                                    ->weight('bold'),
                                TextEntry::make('component_role')
                                    ->label('Role')
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('stack.name')
                                    ->label('Stack')
                                    ->badge()
                                    ->color('gray'),
                                TextEntry::make('stack.category')
                                    ->label('Category')
                                    ->badge()
                                    ->color('warning'),
                                TextEntry::make('stack.framework')
                                    ->label('Framework')
                                    ->placeholder('—'),
                                TextEntry::make('stack.language')
                                    ->label('Language')
                                    ->placeholder('—'),
                                TextEntry::make('repo_subpath')
                                    ->label('Repo Subpath')
                                    ->placeholder('(root)')
                                    ->fontFamily('mono'),
                                TextEntry::make('stack.template_repo_url')
                                    ->label('Template Repo')
                                    ->url(fn ($state) => $state, true)
                                    ->placeholder('—')
                                    ->color('primary'),
                                TextEntry::make('extra_dependencies')
                                    ->label('Extra Dependencies')
                                    ->badge()
                                    ->separator(',')
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Technical Notes')
                            ->placeholder('—')
                            ->prose()
                            ->columnSpanFull(),
                    ]),

                Section::make('Infrastructure')
                    ->description('Databases, caches, storage, queues. Provisioned in docker-compose during scaffold.')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsible()
                    ->components([
                        RepeatableEntry::make('projectInfrastructure')
                            ->hiddenLabel()
                            ->placeholder('No infrastructure assigned. Add one in Edit → Infrastructure.')
                            ->schema([
                                TextEntry::make('infrastructureComponent.name')
                                    ->label('Component')
                                    ->weight('bold'),
                                TextEntry::make('infrastructureComponent.category')
                                    ->label('Category')
                                    ->badge()
                                    ->color('warning'),
                                TextEntry::make('alias')
                                    ->label('Alias')
                                    ->placeholder('—')
                                    ->fontFamily('mono'),
                                TextEntry::make('is_managed')
                                    ->label('Hosting')
                                    ->formatStateUsing(fn ($state) => $state ? 'Self-hosted (Docker)' : 'External')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                                TextEntry::make('external_provider')
                                    ->label('Provider')
                                    ->placeholder('—')
                                    ->visible(fn ($record) => $record && ! $record->is_managed),
                                TextEntry::make('infrastructureComponent.docker_image')
                                    ->label('Docker Image')
                                    ->fontFamily('mono')
                                    ->placeholder('—'),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Design Brief')
                    ->icon('heroicon-o-paint-brush')
                    ->collapsible()
                    ->components([
                        TextEntry::make('design_overview')
                            ->hiddenLabel()
                            ->placeholder('—')
                            ->prose()
                            ->columnSpanFull(),
                        Grid::make(4)
                            ->schema([
                                ImageEntry::make('design_screenshots')
                                    ->hiddenLabel()
                                    ->getStateUsing(function (Project $record) {
                                        $items = $record->design_screenshots ?? [];
                                        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
                                        $disk = Storage::disk('minio');
                                        return collect($items)
                                            ->map(fn ($k) => $disk->url($k))
                                            ->all();
                                    })
                                    ->stacked()
                                    ->limit(8)
                                    ->limitedRemainingText()
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Section::make('References & Inspiration')
                    ->icon('heroicon-o-link')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        RepeatableEntry::make('references')
                            ->schema([
                                TextEntry::make('label')->weight('semibold'),
                                TextEntry::make('url')->url(fn ($state) => $state)->openUrlInNewTab()->color('primary'),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        RepeatableEntry::make('inspiration_links')
                            ->schema([
                                TextEntry::make('label')->weight('semibold'),
                                TextEntry::make('url')->url(fn ($state) => $state)->openUrlInNewTab()->color('primary'),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        RepeatableEntry::make('docs_links')
                            ->schema([
                                TextEntry::make('label')->weight('semibold'),
                                TextEntry::make('url')->url(fn ($state) => $state)->openUrlInNewTab()->color('primary'),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Acceptance Criteria')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextEntry::make('acceptance_criteria')
                            ->hiddenLabel()
                            ->badge()
                            ->separator(',')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Deployment URLs')
                    ->icon('heroicon-o-globe-alt')
                    ->columns(3)
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextEntry::make('repo_url')
                            ->label('Repo')
                            ->url(fn ($state) => $state, true)
                            ->placeholder('—'),
                        TextEntry::make('staging_url')
                            ->label('Staging')
                            ->url(fn ($state) => $state, true)
                            ->placeholder('—'),
                        TextEntry::make('production_url')
                            ->label('Production')
                            ->url(fn ($state) => $state, true)
                            ->placeholder('—'),
                    ]),
            ]);
    }
}
