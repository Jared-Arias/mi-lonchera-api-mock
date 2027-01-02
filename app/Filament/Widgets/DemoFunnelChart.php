<?php

namespace App\Filament\Widgets;

use App\Models\DemoRequest;
use Filament\Widgets\ChartWidget;

class DemoFunnelChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Embudo comercial (Solicitudes de Demo)';

    protected ?string $description = 'Conversión de colegios y bares por etapa CRM';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $stages = [
            'new' => 'Nuevos',
            'contacted' => 'Contactados',
            'pilot' => 'En piloto',
            'converted' => 'Clientes activos',
            'archived' => 'Archivados',
        ];

        $counts = [];
        foreach (array_keys($stages) as $key) {
            $counts[] = DemoRequest::where('status', $key)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Solicitudes',
                    'data' => $counts,
                    'backgroundColor' => [
                        '#F59E0B',
                        '#3B82F6',
                        '#8B5CF6',
                        '#78BD4E',
                        '#6B7280',
                    ],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => array_values($stages),
        ];
    }

    protected function getType(): string
    {
        return 'polarArea';
    }
}
