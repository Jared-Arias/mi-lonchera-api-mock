<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConsentLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'consentLogs';

    protected static ?string $title = 'Auditoría LOPDP';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d M Y H:i'),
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
                    }),
                TextColumn::make('guardian.name')
                    ->label('Representante')
                    ->placeholder('—'),
                TextColumn::make('student.name')
                    ->label('Estudiante')
                    ->placeholder('—'),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('—'),
            ]);
    }
}
