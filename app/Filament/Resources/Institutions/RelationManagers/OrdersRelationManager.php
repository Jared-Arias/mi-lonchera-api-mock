<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Órdenes y Comprobantes';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('student_name')
                    ->label('Cliente / Alumno')
                    ->searchable(),
                TextColumn::make('bar_name')
                    ->label('Bar'),
                TextColumn::make('channel')
                    ->label('Canal')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'pos' ? 'Caja POS' : 'App'),
                TextColumn::make('payment_method')
                    ->label('Pago')
                    ->formatStateUsing(fn (?string $state): string => $state === 'monthly_charge' ? 'Mensualidad' : 'Efectivo'),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('USD')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'delivered' => 'success',
                        'ready' => 'primary',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('payment_method')
                    ->label('Método de pago')
                    ->options([
                        'monthly_charge' => 'Mensualidad / Billetera',
                        'cash' => 'Efectivo',
                    ]),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'ready' => 'Listo QR',
                        'delivered' => 'Entregado',
                        'cancelled' => 'Anulada',
                    ]),
            ]);
    }
}
