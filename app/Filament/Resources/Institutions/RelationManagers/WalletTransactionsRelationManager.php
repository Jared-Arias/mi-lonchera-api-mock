<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WalletTransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'walletTransactions';

    protected static ?string $title = 'Libro Contable';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#'),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d M Y H:i'),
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
                        default => (string) $state,
                    }),
                TextColumn::make('balance_before')
                    ->label('Antes')
                    ->money('USD'),
                TextColumn::make('amount')
                    ->label('Monto')
                    ->formatStateUsing(fn ($state): string => ((float) $state >= 0 ? '+' : '').'$'.number_format((float) $state, 2))
                    ->color(fn ($state): string => (float) $state >= 0 ? 'success' : 'danger')
                    ->weight('bold'),
                TextColumn::make('balance_after')
                    ->label('Después')
                    ->money('USD')
                    ->weight('bold'),
                TextColumn::make('note')
                    ->label('Detalle')
                    ->limit(32),
            ]);
    }
}
