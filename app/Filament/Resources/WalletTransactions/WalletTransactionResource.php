<?php

namespace App\Filament\Resources\WalletTransactions;

use App\Filament\Resources\WalletTransactions\Pages\ManageWalletTransactions;
use App\Models\Institution;
use App\Models\WalletTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

use UnitEnum;

class WalletTransactionResource extends Resource
{
    protected static ?string $model = WalletTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Operación & Finanzas';

    protected static ?string $navigationLabel = 'Libro Contable';

    protected static ?string $modelLabel = 'Asiento Contable';

    protected static ?string $pluralModelLabel = 'Libro Contable';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('student_name')
                    ->label('Estudiante')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->label('Movimiento')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'opening_balance' => 'Saldo inicial',
                        'topup' => 'Recarga',
                        'purchase' => 'Consumo',
                        'refund' => 'Reembolso',
                        'adjustment' => 'Ajuste',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'topup', 'opening_balance' => 'success',
                        'refund' => 'info',
                        'purchase' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('balance_before')
                    ->label('Antes')
                    ->money('USD')
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->label('Monto')
                    ->formatStateUsing(fn ($state): string => ((float) $state >= 0 ? '+' : '').'$'.number_format((float) $state, 2))
                    ->color(fn ($state): string => (float) $state >= 0 ? 'success' : 'danger')
                    ->weight('bold'),
                TextColumn::make('balance_after')
                    ->label('Después')
                    ->money('USD')
                    ->placeholder('—')
                    ->weight('bold'),
                TextColumn::make('note')
                    ->label('Detalle')
                    ->limit(36)
                    ->placeholder('—'),
                TextColumn::make('request_id')
                    ->label('Request ID')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Movimiento')
                    ->options([
                        'opening_balance' => 'Saldo inicial',
                        'topup' => 'Recarga',
                        'purchase' => 'Consumo',
                        'refund' => 'Reembolso',
                        'adjustment' => 'Ajuste',
                    ]),
                SelectFilter::make('institution_id')
                    ->label('Colegio')
                    ->options(fn () => Institution::pluck('name', 'id')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageWalletTransactions::route('/'),
        ];
    }
}
