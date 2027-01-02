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
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $title = 'Catálogo de Productos';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('ID producto')
                    ->required()
                    ->disabledOn('edit')
                    ->maxLength(64),
                Select::make('bar_id')
                    ->label('Bar')
                    ->options(fn () => Bar::where('institution_id', $this->getOwnerRecord()->getKey())->pluck('name', 'id')->all())
                    ->required(),
                Select::make('category')
                    ->label('Categoría')
                    ->options([
                        'Combos' => 'Combos',
                        'Bebidas' => 'Bebidas',
                        'Frutas' => 'Frutas',
                        'Salados' => 'Salados',
                        'Dulces' => 'Dulces',
                    ])
                    ->required(),
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(120),
                TextInput::make('price')
                    ->label('Precio (USD)')
                    ->numeric()
                    ->prefix('$')
                    ->required(),
                Toggle::make('is_available')
                    ->label('Disponible')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Producto')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('category')
                    ->label('Categoría')
                    ->badge(),
                TextColumn::make('bar_id')
                    ->label('Bar'),
                TextColumn::make('price')
                    ->label('Precio')
                    ->money('USD')
                    ->sortable(),
                IconColumn::make('is_available')
                    ->label('Disponible')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Nuevo producto'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
