<?php

namespace App\Filament\Widgets;

use App\Models\Bar;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class SchoolBarsRevenueChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Volumen por Bar y Colegio';

    protected ?string $description = 'Comparativa consolidada de facturación por punto escolar';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $bars = Bar::with('institution')->get();
        $labels = [];
        $revenues = [];

        foreach ($bars as $bar) {
            $schoolShort = $bar->institution?->name ?? $bar->institution_id;
            $labels[] = "{$bar->name} ({$schoolShort})";
            $rev = (float) Order::where('bar_id', $bar->id)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');
            $revenues[] = round($rev, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Ventas acumuladas (USD)',
                    'data' => $revenues,
                    'backgroundColor' => [
                        'rgba(120, 189, 78, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(59, 130, 246, 0.85)',
                    ],
                    'borderRadius' => 8,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
