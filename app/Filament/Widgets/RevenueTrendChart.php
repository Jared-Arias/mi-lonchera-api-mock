<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class RevenueTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Tendencia de ventas (últimos 7 días)';

    protected ?string $description = 'Volumen diario en USD comparando Pedidos App vs Caja POS';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $labels = [];
        $appSeries = [];
        $posSeries = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $labels[] = $day->translatedFormat('d M');

            $appTotal = (float) Order::whereDate('created_at', $day->toDateString())
                ->where('status', '!=', 'cancelled')
                ->where('channel', '!=', 'pos')
                ->sum('total_amount');

            $posTotal = (float) Order::whereDate('created_at', $day->toDateString())
                ->where('status', '!=', 'cancelled')
                ->where('channel', 'pos')
                ->sum('total_amount');

            $appSeries[] = round($appTotal, 2);
            $posSeries[] = round($posTotal, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pedidos App (USD)',
                    'data' => $appSeries,
                    'borderColor' => '#78BD4E',
                    'backgroundColor' => 'rgba(120, 189, 78, 0.18)',
                    'fill' => true,
                    'tension' => 0.36,
                ],
                [
                    'label' => 'Mostrador POS (USD)',
                    'data' => $posSeries,
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'fill' => true,
                    'tension' => 0.36,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
