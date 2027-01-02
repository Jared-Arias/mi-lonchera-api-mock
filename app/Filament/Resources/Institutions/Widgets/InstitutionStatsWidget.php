<?php

namespace App\Filament\Resources\Institutions\Widgets;

use App\Models\Institution;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

class InstitutionStatsWidget extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    public ?Model $record = null;

    protected function getStats(): array
    {
        if (! $this->record instanceof Institution) {
            return [];
        }

        $school = $this->record;
        $openBars = $school->bars()->where('is_open', true)->count();
        $totalBars = $school->bars()->count();
        $students = $school->users()->where('role', 'student')->count();
        $staff = $school->users()->whereIn('role', ['school_admin', 'bar_admin', 'cashier', 'operator'])->count();
        $revenue = (float) $school->orders()->where('status', '!=', 'cancelled')->sum('total_amount');
        $ordersCount = $school->orders()->where('status', '!=', 'cancelled')->count();
        $float = (float) $school->users()->where('role', 'student')->sum('available_balance');

        return [
            Stat::make('Bares del colegio', "{$openBars} / {$totalBars} abiertos")
                ->description("{$staff} miembros de personal")
                ->color('success'),
            Stat::make('Matrícula activa', (string) $students)
                ->description('Estudiantes registrados')
                ->color('primary'),
            Stat::make('Ventas del colegio', '$'.number_format($revenue, 2))
                ->description("{$ordersCount} órdenes procesadas")
                ->color('info'),
            Stat::make('Saldo en billeteras', '$'.number_format($float, 2))
                ->description('Custodiado en cuentas escolares')
                ->color('warning'),
        ];
    }
}
