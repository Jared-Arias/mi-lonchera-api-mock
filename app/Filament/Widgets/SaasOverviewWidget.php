<?php

namespace App\Filament\Widgets;

use App\Models\Bar;
use App\Models\DemoRequest;
use App\Models\Institution;
use App\Models\Order;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SaasOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $activeSchools = Institution::where('is_active', true)->count();
        $openBars = Bar::where('is_open', true)->count();
        $totalBars = Bar::count();
        $studentsCount = User::where('role', 'student')->count();

        $newDemos = DemoRequest::where('status', 'new')->count();
        $totalDemos = DemoRequest::count();

        $mrr = (float) Institution::where('is_active', true)
            ->where('plan_type', '!=', 'pilot')
            ->sum('monthly_fee');
        $pilotCount = Institution::where('plan_type', 'pilot')->count();

        $volume = (float) Order::where('status', '!=', 'cancelled')->sum('total_amount');
        $walletFloat = (float) User::where('role', 'student')->sum('available_balance');

        return [
            Stat::make('Colegios activos', (string) $activeSchools)
                ->description("{$openBars}/{$totalBars} bares abiertos · {$studentsCount} alumnos")
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->chart([1, 1, 2, 2, 3, max(1, $activeSchools)])
                ->color('success'),

            Stat::make('MRR SaaS recurrente', '$'.number_format($mrr, 2))
                ->description("{$pilotCount} en piloto · meta $29/bar")
                ->descriptionIcon(Heroicon::OutlinedCurrencyDollar)
                ->chart([0, 29, 29, 58, 87, max(29, (int) $mrr)])
                ->color('primary'),

            Stat::make('Volumen transaccionado', '$'.number_format($volume, 2))
                ->description('Saldo en billeteras: $'.number_format($walletFloat, 2))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->chart([12, 18, 25, 31, 42, max(10, (int) $volume)])
                ->color('info'),

            Stat::make('Leads de Demo nuevos', (string) $newDemos)
                ->description("{$totalDemos} solicitudes en el embudo CRM")
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                ->chart([1, 2, 1, 3, 2, max(1, $totalDemos)])
                ->color($newDemos > 0 ? 'warning' : 'gray'),
        ];
    }
}
