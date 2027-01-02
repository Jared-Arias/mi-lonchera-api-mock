<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class PaymentMethodsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Distribución por método de pago';

    protected ?string $description = 'Participación en USD: Billetera/Mensualidad vs Efectivo';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $monthly = round((float) Order::where('status', '!=', 'cancelled')
            ->where('payment_method', 'monthly_charge')
            ->sum('total_amount'), 2);

        $cash = round((float) Order::where('status', '!=', 'cancelled')
            ->where('payment_method', 'cash')
            ->sum('total_amount'), 2);

        $cancelled = round((float) Order::where('status', 'cancelled')
            ->sum('total_amount'), 2);

        return [
            'datasets' => [
                [
                    'label' => 'USD',
                    'data' => [$monthly, $cash, $cancelled],
                    'backgroundColor' => [
                        '#78BD4E',
                        '#10B981',
                        '#EF4444',
                    ],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => [
                'Billetera / Mensualidad',
                'Efectivo en caja',
                'Anuladas / Reembolsos',
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
