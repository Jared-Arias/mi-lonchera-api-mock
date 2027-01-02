<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use App\Models\Bar;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Usuarios, Staff y Familias';

    public function form(Schema $schema): Schema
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
                    ->label('Rol en el colegio')
                    ->options([
                        'school_admin' => 'Rectorado / Admin. Escolar',
                        'bar_admin' => 'Administrador de Bar',
                        'cashier' => 'Cajero POS',
                        'operator' => 'Operador de Bar',
                        'guardian' => 'Tutor / Padre',
                        'student' => 'Estudiante',
                    ])
                    ->required(),
                Select::make('bar_id')
                    ->label('Bar asignado (solo personal)')
                    ->options(fn () => Bar::where('institution_id', $this->getOwnerRecord()->getKey())->pluck('name', 'id')->all())
                    ->nullable(),
                TextInput::make('course')
                    ->label('Curso (solo estudiantes)')
                    ->maxLength(60),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                Toggle::make('is_active')
                    ->label('Cuenta activa')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('username')
                    ->label('Usuario')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'school_admin' => 'Rectorado',
                        'bar_admin' => 'Admin. Bar',
                        'cashier' => 'Cajero POS',
                        'operator' => 'Operador',
                        'guardian' => 'Tutor',
                        'student' => 'Estudiante',
                        'super_admin' => 'Super Admin',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'school_admin' => 'info',
                        'bar_admin' => 'primary',
                        'cashier', 'operator' => 'warning',
                        'guardian' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('course')
                    ->label('Curso')
                    ->placeholder('—'),
                TextColumn::make('available_balance')
                    ->label('Saldo')
                    ->money('USD')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Rol')
                    ->options([
                        'school_admin' => 'Rectorado',
                        'bar_admin' => 'Admin. Bar',
                        'cashier' => 'Cajero POS',
                        'operator' => 'Operador',
                        'guardian' => 'Tutor',
                        'student' => 'Estudiante',
                    ]),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nuevo usuario del colegio')
                    ->mutateDataUsing(function (array $data): array {
                        $data['institution_name'] = $this->getOwnerRecord()->name;

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
