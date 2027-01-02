<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BarsRelationManager extends RelationManager
{
    protected static string $relationship = 'bars';

    protected static ?string $title = 'Bares Escolares';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('Identificador (slug)')
                    ->required()
                    ->maxLength(64)
                    ->disabledOn('edit')
                    ->placeholder('ej. bar-secundaria'),
                TextInput::make('name')
                    ->label('Nombre del bar')
                    ->required()
                    ->maxLength(120),
                Select::make('currency_code')
                    ->label('Moneda')
                    ->options(['USD' => 'USD ($)', 'COP' => 'COP ($)', 'PEN' => 'PEN (S/)', 'MXN' => 'MXN ($)'])
                    ->default('USD')
                    ->required(),
                TextInput::make('next_pickup_slot_label')
                    ->label('Próximo recreo / horario')
                    ->default('Recreo 10:30')
                    ->maxLength(80),
                Toggle::make('is_open')
                    ->label('Bar abierto')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('next_pickup_slot_label')
                    ->label('Horario activo'),
                IconColumn::make('is_open')
                    ->label('Operando')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Agregar bar'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
