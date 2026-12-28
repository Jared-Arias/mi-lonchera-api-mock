<?php

namespace App\Filament\Resources\Institutions;

use App\Filament\Resources\Institutions\Pages\ManageInstitutions;
use App\Models\Institution;
use BackedEnum;
use Filament\Actions\DeleteAction;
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

class InstitutionResource extends Resource
{
    protected static ?string $model = Institution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Colegios';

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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Institución')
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
                TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->counts('users')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d M Y')
                    ->sortable(),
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
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInstitutions::route('/'),
        ];
    }
}
