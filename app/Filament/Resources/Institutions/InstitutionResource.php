<?php

namespace App\Filament\Resources\Institutions;

use App\Filament\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Resources\Institutions\Pages\EditInstitution;
use App\Filament\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Resources\Institutions\RelationManagers\BarsRelationManager;
use App\Filament\Resources\Institutions\RelationManagers\ConsentLogsRelationManager;
use App\Filament\Resources\Institutions\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Institutions\RelationManagers\ProductsRelationManager;
use App\Filament\Resources\Institutions\RelationManagers\UsersRelationManager;
use App\Filament\Resources\Institutions\RelationManagers\WalletTransactionsRelationManager;
use App\Models\Institution;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class InstitutionResource extends Resource
{
    protected static ?string $model = Institution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Comercial & Colegios';

    protected static ?string $navigationLabel = 'Colegios (Centro)';

    protected static ?string $modelLabel = 'Colegio';

    protected static ?string $pluralModelLabel = 'Colegios';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('Identificador (slug)')
                    ->required()
                    ->maxLength(64)
                    ->disabledOn('edit')
                    ->placeholder('ej. colegio-san-jose'),
                TextInput::make('name')
                    ->label('Nombre de la institución')
                    ->required()
                    ->maxLength(160),
                TextInput::make('ruc')
                    ->label('RUC')
                    ->maxLength(32),
                TextInput::make('address')
                    ->label('Dirección')
                    ->maxLength(255),
                Select::make('plan_type')
                    ->label('Plan SaaS')
                    ->options([
                        'pilot' => 'Piloto (30 días)',
                        'bar_29' => 'Plan Bar Escolar ($29/mes)',
                        'institutional' => 'Plan Institucional (Multi-bar)',
                    ])
                    ->default('pilot')
                    ->required(),
                TextInput::make('monthly_fee')
                    ->label('Mensualidad (USD)')
                    ->numeric()
                    ->prefix('$')
                    ->default(29.00)
                    ->required(),
                Select::make('currency_code')
                    ->label('Moneda')
                    ->options([
                        'USD' => 'USD ($)',
                        'COP' => 'COP ($)',
                        'PEN' => 'PEN (S/)',
                        'MXN' => 'MXN ($)',
                    ])
                    ->default('USD')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Licencia activa')
                    ->default(true),
                TextInput::make('announcement_title')
                    ->label('Título de comunicado escolar')
                    ->maxLength(160),
                Textarea::make('announcement_body')
                    ->label('Mensaje del comunicado')
                    ->rows(2),
                Toggle::make('announcement_active')
                    ->label('Mostrar comunicado en la app')
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Institución')
                    ->description(fn (Institution $record): string => "ID: {$record->id}")
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('plan_type')
                    ->label('Plan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'bar_29' => 'Bar $29/mes',
                        'institutional' => 'Institucional',
                        default => 'Piloto',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'bar_29' => 'success',
                        'institutional' => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('monthly_fee')
                    ->label('Tarifa')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('bars_count')
                    ->label('Bares')
                    ->counts('bars')
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->counts('users')
                    ->sortable(),
                TextColumn::make('orders_count')
                    ->label('Órdenes')
                    ->counts('orders')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('plan_type')
                    ->label('Plan')
                    ->options([
                        'pilot' => 'Piloto',
                        'bar_29' => 'Bar $29/mes',
                        'institutional' => 'Institucional',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Gestionar colegio'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            BarsRelationManager::class,
            UsersRelationManager::class,
            ProductsRelationManager::class,
            OrdersRelationManager::class,
            WalletTransactionsRelationManager::class,
            ConsentLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutions::route('/'),
            'create' => CreateInstitution::route('/create'),
            'edit' => EditInstitution::route('/{record}/edit'),
        ];
    }
}
