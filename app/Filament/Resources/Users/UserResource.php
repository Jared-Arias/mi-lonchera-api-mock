<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Institution;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Operación & Finanzas';

    protected static ?string $navigationLabel = 'Usuarios SaaS';

    protected static ?string $modelLabel = 'Usuario';

    protected static ?string $pluralModelLabel = 'Usuarios';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre completo')
                    ->required()
                    ->maxLength(120),
                TextInput::make('username')
                    ->label('Usuario')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(60),
                TextInput::make('email')
                    ->label('Correo')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(140),
                Select::make('role')
                    ->label('Rol')
                    ->options([
                        'super_admin' => 'Super Admin SaaS',
                        'school_admin' => 'Rectorado / Colegio',
                        'bar_admin' => 'Administrador de Bar',
                        'cashier' => 'Cajero POS',
                        'operator' => 'Operador de Bar',
                        'guardian' => 'Tutor / Padre',
                        'student' => 'Estudiante',
                    ])
                    ->required(),
                Select::make('institution_id')
                    ->label('Colegio')
                    ->options(fn () => Institution::pluck('name', 'id')->all())
                    ->default('demo-school')
                    ->searchable()
                    ->required(),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText('Déjalo vacío al editar para mantener la contraseña actual.'),
                Toggle::make('is_active')
                    ->label('Cuenta activa')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('username')
                    ->label('Usuario')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'school_admin' => 'info',
                        'bar_admin' => 'primary',
                        'cashier', 'operator' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('institution_id')
                    ->label('Colegio')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Rol')
                    ->options([
                        'super_admin' => 'Super Admin SaaS',
                        'school_admin' => 'Rectorado / Colegio',
                        'bar_admin' => 'Administrador de Bar',
                        'cashier' => 'Cajero POS',
                        'operator' => 'Operador de Bar',
                        'guardian' => 'Tutor / Padre',
                        'student' => 'Estudiante',
                    ]),
                SelectFilter::make('institution_id')
                    ->label('Colegio')
                    ->options(fn () => Institution::pluck('name', 'id')->all()),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
