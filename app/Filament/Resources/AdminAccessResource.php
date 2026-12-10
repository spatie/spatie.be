<?php

namespace App\Filament\Resources;

use App\Enums\AdminRole;
use App\Filament\Resources\AdminAccessResource\Pages\ManageAdminAccess;
use App\Models\AdminAccess;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class AdminAccessResource extends Resource
{
    protected static ?string $model = AdminAccess::class;

    protected static ?string $navigationLabel = 'Admin access';

    protected static ?string $modelLabel = 'address';

    protected static ?string $pluralModelLabel = 'Admin access';

    protected static string | \UnitEnum | null $navigationGroup = 'Team';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')
                ->label('Spatie email address')
                ->email()
                ->required()
                ->maxLength(255)
                ->mutateStateForValidationUsing(fn (?string $state): string => strtolower(trim($state ?? '')))
                ->dehydrateStateUsing(fn (string $state): string => strtolower(trim($state)))
                ->rules(['ends_with:@spatie.be'])
                ->validationMessages(['ends_with' => 'Use an @spatie.be email address.'])
                ->unique()
                ->helperText('They can sign in with Google as soon as you add their address. No invitation email is sent.'),
            static::roleSelect(),
        ])->columns(1);
    }

    public static function roleSelect(): Select
    {
        return Select::make('role')->options([
            AdminRole::FullAccess->value => 'Full access',
            AdminRole::Writer->value => 'Writer',
        ])->required()->default(AdminRole::Writer->value)->native()
            ->helperText('Writers can only manage blog posts. Full access includes all admin sections and access management.');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Email address')->searchable(),
                TextColumn::make('role')->formatStateUsing(fn (AdminRole $state): string => $state === AdminRole::FullAccess ? 'Full access' : 'Writer'),
            ])
            ->stackedOnMobile()
            ->defaultSort('email')
            ->paginated(false)
            ->recordActions([
                EditAction::make()->label('Change role')->schema([static::roleSelect()])
                    ->modalHeading('Change role')
                    ->using(function (AdminAccess $record, array $data, EditAction $action): AdminAccess {
                        try {
                            $record->changeRole(AdminRole::from($data['role']));
                        } catch (ValidationException $exception) {
                            throw ValidationException::withMessages([
                                "mountedActions.{$action->getNestingIndex()}.data.role" => $exception->errors()['role'],
                            ]);
                        }

                        return $record;
                    }),
                DeleteAction::make()
                    ->label('Remove access')
                    ->disabled(fn (AdminAccess $record): bool => $record->role === AdminRole::FullAccess && AdminAccess::query()->where('role', AdminRole::FullAccess)->count() <= 1)
                    ->tooltip(fn (AdminAccess $record): ?string => $record->role === AdminRole::FullAccess && AdminAccess::query()->where('role', AdminRole::FullAccess)->count() <= 1
                        ? 'Add another full-access address before removing the last full-access administrator.'
                        : null)
                    ->modalHeading(fn (AdminAccess $record): string => "Remove access for {$record->email}?")
                    ->modalDescription('They will lose admin access on their next request. Their regular account will not be deleted.')
                    ->modalSubmitActionLabel('Remove access')
                    ->using(fn (AdminAccess $record): bool => $record->revoke()),
            ])
            ->emptyStateHeading('No approved addresses')
            ->emptyStateDescription('Add a Spatie address to let someone sign in with Google.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdminAccess::route('/')];
    }
}
