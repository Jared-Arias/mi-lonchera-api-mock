<?php

namespace App\Filament\Resources\ConsentLogs;

use App\Filament\Resources\ConsentLogs\Pages\ManageConsentLogs;
use App\Models\ConsentLog;
use App\Models\Institution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

use UnitEnum;

class ConsentLogResource extends Resource
{
    protected static ?string $model = ConsentLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Seguridad & Cumplimiento';

    protected static ?string $navigationLabel = 'Auditoría LOPDP';

    protected static ?string $modelLabel = 'Registro LOPDP';

    protected static ?string $pluralModelLabel = 'Auditoría LOPDP';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha y hora')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('institution_id')
                    ->label('Colegio')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('Evento')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'allergies_updated' => 'Alergias actualizadas',
                        'carnet_paused' => 'Carnet pausado',
                        'carnet_resumed' => 'Carnet reactivado',
                        'balance_topup' => 'Recarga de saldo',
                        'controls_updated' => 'Límites actualizados',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'carnet_paused' => 'danger',
                        'allergies_updated' => 'warning',
                        'carnet_resumed', 'balance_topup' => 'success',
                        default => 'info',
                    }),
                TextColumn::make('guardian.name')
                    ->label('Representante')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('student.name')
                    ->label('Estudiante')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Evento')
                    ->options([
                        'allergies_updated' => 'Alergias actualizadas',
                        'carnet_paused' => 'Carnet pausado',
                        'carnet_resumed' => 'Carnet reactivado',
                        'balance_topup' => 'Recarga de saldo',
                        'controls_updated' => 'Límites actualizados',
                    ]),
                SelectFilter::make('institution_id')
                    ->label('Colegio')
                    ->options(fn () => Institution::pluck('name', 'id')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageConsentLogs::route('/'),
        ];
    }
}
