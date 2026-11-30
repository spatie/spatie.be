<?php

namespace App\Filament\Resources\Content;

use App\Console\Commands\ImportGitHubRepositoriesCommand;
use App\Docs\Docs;
use App\Filament\Resources\Content\RepositoryResource\Pages\CreateRepository;
use App\Filament\Resources\Content\RepositoryResource\Pages\EditRepository;
use App\Filament\Resources\Content\RepositoryResource\Pages\ListRepositories;
use App\Filament\Tables\Columns\BooleanColumn;
use App\Filament\Tables\Columns\ResourceLinkColumn;
use App\Jobs\ImportDocsForRepositoryJob;
use App\Models\Repository;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\HtmlString;

class RepositoryResource extends Resource
{
    protected static ?string $model = Repository::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->integer()
                    ->columnStart(1)
                    ->disabled(),
                TextInput::make('name')
                    ->columnStart(1)
                    ->required(),
                Select::make('visibility')
                    ->options(['public' => 'Public', 'staff' => 'Spatie staff only'])
                    ->default('staff')
                    ->required()
                    ->columnStart(1),
                TextInput::make('documentation_url')
                    ->columnStart(1),
                TextInput::make('blogpost_url')
                    ->columnStart(1),
                Select::make('ad_id')
                    ->relationship(name: 'ad')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                    ->columnStart(1),
                Toggle::make('ad_should_be_randomized')
                    ->columnStart(1),
                Section::make('Branding')->schema([
                    ColorPicker::make('accent_color')
                        ->columnStart(1),
                    Toggle::make('light_button_text')->columnStart(1),
                    Textarea::make('logo_svg')
                        ->rows(5)
                        ->columnStart(1),
                ]),
                Section::make('Docs')->schema([
                    KeyValue::make('docs_branches')
                        ->keyLabel('Branch')
                        ->valueLabel('Version')
                        ->nullable()
                        ->columnStart(1),
                    TextInput::make('docs_category')->columnStart(1),
                    Toggle::make('has_issues')->columnStart(1),
                    TextInput::make('intro_title')
                        ->columnStart(1),
                    Textarea::make('intro_text')
                        ->rows(5)
                        ->columnStart(1),
                ]),
                Section::make('Github Header')->schema([
                    TextInput::make('banner_title')
                        ->nullable(),
                    Placeholder::make('dark_github_header')
                        ->columnStart(1)
                        ->content(fn ($record) => $record ? $record->darkGithubHeader() : null),
                    Placeholder::make('dark_github_header_preview')
                        ->label('')
                        ->content(fn ($record) => new HtmlString("<img src=\"{$record->darkGithubHeader()}\" alt=\"Dark GitHub header preview\">")),
                    Placeholder::make('light_github_header')
                        ->columnStart(1)
                        ->content(fn ($record) => $record ? $record->lightGithubHeader() : null),
                    Placeholder::make('light_github_header_preview')
                        ->label('')
                        ->content(fn ($record) => new HtmlString("<img src=\"{$record->lightGithubHeader()}\" alt=\"Dark GitHub header preview\">")),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                ResourceLinkColumn::make(
                    'ad.name',
                    function (Repository $record) {
                        if (! $record->ad) {
                            return null;
                        }

                        return route('filament.admin.resources.content.ads.edit', ['record' => $record->ad]);
                    },
                )->openUrlInNewTab(),
                BooleanColumn::make('ad_should_be_randomized'),
                TextColumn::make('docs_synced_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('sync docs')
                    ->button()
                    ->requiresConfirmation()
                    ->icon('heroicon-o-arrow-path')
                    ->hidden(function (Repository $record) {
                        return ! Docs::configurations()->contains('name', $record->name);
                    })
                    ->action(fn (Repository $record) => dispatch(new ImportDocsForRepositoryJob($record->name))),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                Action::make('Import docs')
                    ->button()
                    ->requiresConfirmation()
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => dispatch(
                        fn () =>
                        Artisan::call(ImportGitHubRepositoriesCommand::class)
                    )->onQueue('long-running')),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRepositories::route('/'),
            'create' => CreateRepository::route('/create'),
            'edit' => EditRepository::route('/{record}/edit'),
        ];
    }
}
