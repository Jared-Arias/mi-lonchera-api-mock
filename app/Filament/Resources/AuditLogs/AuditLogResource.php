<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use App\Models\Institution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Seguridad & Cumplimiento';

    protected static ?string $navigationLabel = 'Auditoría General';

    protected static ?string $modelLabel = 'Evento de Auditoría';

    protected static ?string $pluralModelLabel = 'Auditoría General';

    protected static ?int $navigationSort = 6;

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
                TextColumn::make('actor.name')
                    ->label('Responsable')
                    ->placeholder('Sistema')
                    ->searchable(),
                TextColumn::make('action')
                    ->label('Acción')
                    ->badge()
                    ->color('info'),
                TextColumn::make('entity_type')
                    ->label('Entidad'),
                TextColumn::make('entity_id')
                    ->label('ID Entidad')
                    ->placeholder('—'),
                TextColumn::make('request_id')
                    ->label('Request ID')
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('institution_id')
                    ->label('Colegio')
                    ->options(fn () => Institution::pluck('name', 'id')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
        ];
    }
}
