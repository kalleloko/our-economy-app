<?php

namespace App\Livewire;

use Livewire\Component;
use App\Http\Resources\HtmlAttributes;

class Chart extends Component
{

    public array $chartData = [];
    public string $main_attributes = '';

    public function mount($chartData, string|array|HtmlAttributes $attributes = [])
    {
        $this->chartData = $chartData;
        $attributes = HtmlAttributes::make($attributes);
        $attributes->set('class', 'mb-5');
        $this->main_attributes = $attributes->get_string();
    }
    public function render()
    {
        return view('livewire.chart', ['chartData' => $this->chartData]);
    }

    public static function makeDataset(array $options): array
    {
        $options = array_merge(
            [
                'label' => '',
                'data' => [],
                'borderColor' => '',
                'borderWidth' => 0
            ],
            $options,
        );
        if (!($options['backgroundColor'] ?? null)) {
            $options['backgroundColor'] = 'rgba(211, 211, 211, 1)';
        }
        if ($options['borderWidth']) {
            if (!($options['borderColor'] ?? null)) {
                // $options['borderColor'] = self::setOpacity($options['backgroundColor'], 1);
            }
        }
        switch ($options['type'] ?? 'line') {
            case 'bar':
                // $options['barPercentage'] = 1;
                // $options['categoryPercentage'] = 1;
                break;

            case 'line':
                // $options['lineTension'] = .2;
                $options['borderWidth'] = 3;
                $options['borderColor'] = $options['backgroundColor'];
                break;
        }
        return $options;
    }

    public static function setOpacity(string $color, float $opacity): string
    {
        return preg_replace('/([\d\.]+\s*)\)/', $opacity . ')', $color);
    }
}
