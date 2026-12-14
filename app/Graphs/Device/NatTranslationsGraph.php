<?php

namespace App\Graphs\Device;

use App\Data\Graphing\DataSeries;
use App\Data\Graphing\GraphOptions;

class NatTranslationsGraph extends DeviceGraph
{
    public function getTitle(): string
    {
        return __('graph.device.nat_translations.title', ['device' => $this->device()->display]);
    }

    /**
     * @return array<string, DataSeries>
     */
    public function getSeries(): array
    {
        return [
            'active' => new DataSeries($this->metric('nat_translations'), 'active', __('graph.device.nat_translations.active')),
        ];
    }

    protected function options(): GraphOptions
    {
        return new GraphOptions(scaleMin: 0, verticalLabel: __('graph.device.nat_translations.translations'));
    }
}
