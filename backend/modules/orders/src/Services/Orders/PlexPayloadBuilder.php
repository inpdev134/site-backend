<?php

declare(strict_types=1);

namespace Advensys\Orders\Services\Orders;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Models\FormData;
use AutoDB\Enums\EngineTypeEnum;
use AutoDB\Enums\TransmissionEnum;
use Carbon\Carbon;

/**
 * Собирает тело заявки для Plex.
 *
 * Раньше эта логика дублировалась в разовой команде app:tmp-send-plex;
 * вынесена сюда, чтобы синхронная отправка и ретро-отправка не расходились.
 */
final readonly class PlexPayloadBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(FormDataDto $formDataDto, FormData $formData, ?Car $car = null): array
    {
        $data = [
            'type' => 'bank',
            'source' => [
                'dealerId' => config('plex.dealer_id'),
                'websiteId' => config('plex.website_id'),
            ],
            'dateTime' => Carbon::parse($formData->created_at)->setTimezone('UTC')->format('Y-m-d H:i:s'),
            'values' => [
                'clientName' => $formDataDto->name,
                'clientPhone' => $formDataDto->phone,
            ],
            'offer' => [
                'condition' => $this->condition($car),
                'url' => $formDataDto->page_route,
            ],
        ];

        if (! empty($car)) {
            $data['offer']['mark'] = $car->brand_name;
            $data['offer']['model'] = $car->model_name;
            $data['offer']['generation'] = $car->generation_name;
            $data['offer']['bodyType'] = $car->body_name;
            $data['offer']['modification'] = $car->modification_name;
            $data['offer']['complectation'] = $car->equipment_set_name;
            $data['offer']['engineType'] = EngineTypeEnum::from($car->engine_type)->label();
            $data['offer']['enginePower'] = $car->horse_power;
            $data['offer']['engineVolume'] = $car->volume_litres;
            $data['offer']['gearbox'] = TransmissionEnum::from($car->transmission)->label();
            $data['offer']['price'] = $car->price;
            $data['offer']['year'] = $car->year;
            $data['offer']['run'] = $car->run;
            $data['offer']['color'] = ($car->color) ? $car->color->label() : '';
            $data['offer']['owners'] = (string) $car->owners;
        }

        return $data;
    }

    /**
     * Plex различает новые авто и б/у: виртуальные и «свежие» авто считаются новыми.
     */
    public function condition(?Car $car = null): string
    {
        if (empty($car)) {
            return 'new';
        }

        if ($car->type === CarTypeEnum::VIRTUAL->value) {
            return 'new';
        }

        if ($car->year >= (int) config('info.fresh_year') && $car->run <= (int) config('info.fresh_run')) {
            return 'new';
        }

        return 'used';
    }
}
