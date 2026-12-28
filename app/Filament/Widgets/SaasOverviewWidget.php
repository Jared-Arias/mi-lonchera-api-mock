<?php

namespace App\Filament\Widgets;

use App\Models\DemoRequest;
use App\Models\Institution;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class SaasOverviewWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $activeSchools = Institution::where('is_active', true)->count();
        $newDemos = DemoRequest::where('status', 'new')->count();
        $totalDemos = DemoRequest::count();
        $mrr = (float) Institution::where('is_active', true)
            ->where('plan_type', '!=', 'pilot')
            ->sum('monthly_fee');
        $studentsCount = User::where('role', 'student')->count();
        $volume = (float) DB::table('orders')->where('status', '!=', 'cancelled')->sum('total_amount');

        return [
            Stat::make('Colegios activos', (string) $activeSchools)
                ->description("{$studentsCount} estudiantes registrados")
                ->color('success'),
            Stat::make('Solicitudes de demo nuevas', (string) $newDemos)
                ->description("{$totalDemos} solicitudes totales recibidas")
                ->color($newDemos > 0 ? 'warning' : 'gray'),
            Stat::make('MRR SaaS estimado', '$'.number_format($mrr, 2))
                ->description('Suscripciones activas (excl. pilotos)')
                ->color('primary'),
            Stat::make('Volumen transaccionado', '$'.number_format($volume, 2))
                ->description('Total acumulado en bares escolares')
                ->color('info'),
        ];
    }
}
