<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Models\ProjectAsset;
use App\Services\AgentActivityBroadcaster;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assets';

    protected static ?string $title = 'Documents & Assets';

    protected static string|BackedEnum|null $icon = 'heroicon-o-document-arrow-up';

    public const KIND_OPTIONS = [
        'document'        => 'Document (PDF / Brief / Contract)',
        'design'          => 'Design',
        'screenshot'      => 'Screenshot',
        'logo'            => 'Logo',
        'wireframe'       => 'Wireframe',
        'mockup'          => 'Mockup',
        'social'          => 'Social Media Asset',
        'video'           => 'Video',
        'generated_image' => 'Generated Image',
        'other'           => 'Other',
    ];

    public function form(Schema $schema): Schema
    {
        // Used by EditAction (post-upload metadata edits)
        return $schema->components([
            TextInput::make('filename')
                ->required()
                ->maxLength(255),

            Select::make('kind')
                ->required()
                ->options(self::KIND_OPTIONS),

            Textarea::make('caption')
                ->rows(3),

            TextInput::make('uploaded_by_role')
                ->required()
                ->default('system')
                ->helperText('Fahim role that produced this asset.'),
        ]);
    }

    public function table(Table $table): Table
    {
        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');

        return $table
            ->recordTitleAttribute('filename')
            ->columns([
                IconColumn::make('kind_icon')
                    ->label('')
                    ->getStateUsing(fn ($record) => match (true) {
                        Str::startsWith($record->mime_type ?? '', 'image/') => 'heroicon-o-photo',
                        Str::startsWith($record->mime_type ?? '', 'video/') => 'heroicon-o-film',
                        $record->mime_type === 'application/pdf'            => 'heroicon-o-document-text',
                        default                                              => 'heroicon-o-document',
                    })
                    ->color('gray'),

                TextColumn::make('filename')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => $record->public_url ?: $disk->url($record->minio_key))
                    ->openUrlInNewTab(),

                TextColumn::make('kind')
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::KIND_OPTIONS[$state] ?? $state),

                TextColumn::make('uploaded_by_role')
                    ->label('Uploaded by')
                    ->sortable()
                    ->searchable()
                    ->placeholder('system')
                    ->badge()
                    ->color('info'),

                TextColumn::make('size_bytes')
                    ->label('Size')
                    ->sortable()
                    ->formatStateUsing(function ($state) {
                        if (! $state) {
                            return '-';
                        }
                        if ($state < 1024) {
                            return $state . ' B';
                        }
                        if ($state < 1048576) {
                            return number_format($state / 1024, 1) . ' KB';
                        }

                        return number_format($state / 1048576, 1) . ' MB';
                    }),

                TextColumn::make('caption')
                    ->limit(40)
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make('upload')
                    ->label('Upload Asset')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->modalHeading('Upload a new asset')
                    ->modalDescription('Stored in MinIO under projects/<slug>/documents and indexed in project_assets.')
                    ->schema([
                        FileUpload::make('upload')
                            ->label('File')
                            ->required()
                            ->disk('minio')
                            ->directory(fn () => 'projects/' . $this->getOwnerRecord()->slug . '/documents')
                            ->visibility('public')
                            ->storeFileNamesIn('original_filename')
                            ->maxSize(102400),

                        Select::make('kind')
                            ->required()
                            ->options(self::KIND_OPTIONS)
                            ->default('document')
                            ->native(false),

                        Textarea::make('caption')
                            ->rows(2)
                            ->placeholder('Short description of what this asset is for.'),

                        TextInput::make('uploaded_by_role')
                            ->label('Uploaded by role')
                            ->required()
                            ->default('system')
                            ->helperText('Fahim role name (e.g. UI-UX-Designer, Product-Manager).'),
                    ])
                    ->using(function (array $data, $livewire) use ($disk): ProjectAsset {
                        $project = $livewire->getOwnerRecord();
                        $storedKey = $data['upload'];

                        // Compute display filename & metadata from the stored file
                        $filename = $data['original_filename']
                            ?? basename(is_array($storedKey) ? reset($storedKey) : $storedKey);
                        if (is_array($storedKey)) {
                            $storedKey = reset($storedKey);
                        }

                        $publicUrl = $disk->url($storedKey);
                        $mime = null;
                        $size = null;
                        try {
                            $size = $disk->size($storedKey) ?: null;
                            $mime = $size !== null ? 'application/octet-stream' : null;
                        } catch (\Throwable $e) {
                            // not fatal
                        }

                        $asset = ProjectAsset::create([
                            'project_id'       => $project->id,
                            'kind'             => $data['kind'],
                            'filename'         => $filename,
                            'mime_type'        => $mime,
                            'size_bytes'       => $size,
                            'minio_key'        => $storedKey,
                            'public_url'       => $publicUrl,
                            'caption'          => $data['caption'] ?? null,
                            'uploaded_by_role' => $data['uploaded_by_role'] ?? 'system',
                        ]);

                        // Auto-append visual kinds to design_screenshots so the
                        // infolist gallery picks them up.
                        if (in_array($data['kind'], ['screenshot', 'design', 'wireframe', 'mockup'], true)) {
                            $existing = $project->design_screenshots ?? [];
                            if (! in_array($storedKey, $existing, true)) {
                                $existing[] = $storedKey;
                                $project->design_screenshots = $existing;
                                $project->save();
                            }
                        }

                        app(AgentActivityBroadcaster::class)
                            ->assetUploaded($project, $asset->uploaded_by_role, $asset->filename, $asset->kind, $publicUrl);

                        return $asset;
                    }),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn ($record) => $record->public_url ?: $disk->url($record->minio_key))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function ($record) {
                        try {
                            Storage::disk('minio')->delete($record->minio_key);
                        } catch (\Throwable $e) {
                            // soft-fail; row still gets removed
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function ($records) {
                            foreach ($records as $record) {
                                try {
                                    Storage::disk('minio')->delete($record->minio_key);
                                } catch (\Throwable $e) {
                                    //
                                }
                            }
                        }),
                ]),
            ]);
    }
}
