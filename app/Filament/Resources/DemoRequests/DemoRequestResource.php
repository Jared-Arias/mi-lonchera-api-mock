<?php

namespace App\Filament\Resources\DemoRequests;

use App\Filament\Resources\DemoRequests\Pages\ManageDemoRequests;
use App\Models\DemoRequest;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

use UnitEnum;

class DemoRequestResource extends Resource
{
    protected static ?string $model = DemoRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Comercial & Colegios';

    protected static ?string $navigationLabel = 'Solicitudes de Demo';

    protected static ?string $modelLabel = 'Solicitud de Demo';

    protected static ?string $pluralModelLabel = 'Solicitudes de Demo';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = DemoRequest::where('status', 'new')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('school_name')
                    ->label('Colegio o Bar')
                    ->required()
                    ->maxLength(140),
                TextInput::make('contact_name')
                    ->label('Nombre de contacto')
                    ->required()
                    ->maxLength(120),
                Select::make('contact_role')
                    ->label('Rol')
                    ->options([
                        'concesionario' => 'Administrador de bar',
                        'colegio' => 'Rectorado / Colegio',
                        'padre' => 'Padre / Comité',
                    ])
                    ->default('concesionario'),
                TextInput::make('contact_info')
                    ->label('Correo o WhatsApp')
                    ->required()
                    ->maxLength(140),
                TextInput::make('students_count')
                    ->label('Estudiantes aprox.')
                    ->numeric(),
                Select::make('status')
                    ->label('Estado comercial')
                    ->options([
                        'new' => 'Nuevo',
                        'contacted' => 'Contactado',
                        'pilot' => 'En piloto',
                        'converted' => 'Cliente activo',
                        'archived' => 'Archivado',
                    ])
                    ->default('new')
                    ->required(),
                Textarea::make('notes')
                    ->label('Notas de seguimiento')
                    ->rows(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('school_name')
                    ->label('Colegio / Bar')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('contact_name')
                    ->label('Contacto')
                    ->searchable(),
                TextColumn::make('contact_role')
                    ->label('Rol')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'colegio' => 'Rectorado',
                        'padre' => 'Padre / Comité',
                        default => 'Admin. Bar',
                    }),
                TextColumn::make('contact_info')
                    ->label('Correo / WhatsApp')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('students_count')
                    ->label('Alumnos')
                    ->numeric()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'contacted' => 'Contactado',
                        'pilot' => 'En piloto',
                        'converted' => 'Cliente',
                        'archived' => 'Archivado',
                        default => 'Nuevo',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        'pilot' => 'primary',
                        'converted' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Recibido')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'new' => 'Nuevo',
                        'contacted' => 'Contactado',
                        'pilot' => 'En piloto',
                        'converted' => 'Cliente activo',
                        'archived' => 'Archivado',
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
            'index' => ManageDemoRequests::route('/'),
        ];
    }
}
