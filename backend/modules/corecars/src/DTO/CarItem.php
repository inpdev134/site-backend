<?php

namespace Advensys\Corecar\DTO;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Dto\AbstractDTO;
use Advensys\Dto\DTOInterface;
use AutoDB\Enums\DriveEnum;
use AutoDB\Enums\EngineTypeEnum;
use AutoDB\Enums\TechDetailsTitle;
use AutoDB\Enums\TransmissionEnum;
use Exception;
use OpenApi\Attributes as OAT;


#[OAT\Schema(schema: 'CarItem')]
/**
 * @template TKey of array-key
 * @template TValue of \Illuminate\Database\Eloquent\Model
 */
class CarItem extends AbstractDTO implements DTOInterface
{
	#[OAT\Property()]
	public readonly string  $car_id;
	#[OAT\Property()]
	public readonly string  $type;
	#[OAT\Property()]
	public readonly bool    $hot_offer;
	#[OAT\Property()]
	public readonly string  $pseudo_type;
	#[OAT\Property()]
	public readonly string  $model_version_key;
	#[OAT\Property()]
	public readonly string  $brand;
	#[OAT\Property()]
	public readonly string  $brand_name;
	#[OAT\Property()]
	public readonly ?string $brand_name_ru;
	#[OAT\Property()]
	public readonly string  $model;
	#[OAT\Property()]
	public readonly string  $model_name;
	#[OAT\Property()]
	public readonly ?string $model_name_ru;
	#[OAT\Property()]
	public readonly ?string $model_name_displayed;
	#[OAT\Property()]
	public readonly string  $generation;
	#[OAT\Property()]
	public readonly string  $generation_name;
	#[OAT\Property()]
	public readonly string  $modification;
	#[OAT\Property()]
	public readonly string  $modification_name;
	#[OAT\Property()]
	public readonly string  $equipment_set;
	#[OAT\Property()]
	public readonly string  $equipment_set_name;
	#[OAT\Property()]
	public readonly string  $body;
	#[OAT\Property()]
	public readonly string  $body_name;
	#[OAT\Property()]
	public readonly string  $doors;
	
	#[OAT\Property(description: 'Цена кредитная')]
	public readonly int   $price;
	#[OAT\Property(description: 'Цена базовая (нал)')]
	public readonly int   $base_price;
	public readonly ?int  $adv_marginality;
	#[OAT\Property(items: new OAT\Items(properties: [
		new OAT\Property(property: 'key', description: 'Ключ опции', type: 'string'),
		new OAT\Property(property: 'name', description: 'Название параметра', type: 'string'),
		new OAT\Property(property: 'price', description: 'Цена', type: 'string'),
	]))]
	public readonly array $equipment_items;
	#[OAT\Property(items: new OAT\Items(properties: [
		new OAT\Property(property: 'label', description: 'Название параметра', type: 'string'),
		new OAT\Property(property: 'key', description: 'Ключ параметра', type: 'string'),
		new OAT\Property(property: 'value', description: 'Значение', type: 'string'),
		new OAT\Property(property: 'value_key', description: 'Ключ значения', type: 'string'),
	]))]
	public readonly array $tech_details;
	#[OAT\Property(description: 'Цвета для новых авто', items: new OAT\Items(properties: [
		new OAT\Property(property: 'url', description: 'Url к изображению', type: 'string'),
		new OAT\Property(property: 'key', description: 'Ключ цвета', type: 'string'),
		new OAT\Property(property: 'rgb', description: 'rgb-код цвета', type: 'string'),
		new OAT\Property(property: 'name', description: 'Название цвета', type: 'string'),
		new OAT\Property(
			property: 'model_version_key', description: 'model_version_key к которой относится цвет', type: 'string'
		),
	]))]
	public readonly array $colors;
	
	public readonly array $gallery;
	#[OAT\Property()]
	public readonly int   $skip;
	#[OAT\Property()]
	public readonly int   $limit;
	
	#[OAT\Property(description: 'VIN тачки. для не виртуальных', nullable: true)]
	public readonly string $vin;
	#[OAT\Property(description: 'Год выпуска тачки. для не виртуальных', nullable: true)]
	public readonly int    $year;
	#[OAT\Property(description: 'Цвет. Только для не виртуальных', nullable: true)]
	public readonly string $color;
	#[OAT\Property(description: 'Цвет RGB. для не виртуальных', nullable: true)]
	public readonly string $color_rgb;
	#[OAT\Property(description: 'Кол-во владельцев. для не виртуальных', nullable: true)]
	public readonly int    $owners;
	#[OAT\Property(description: 'Пробег. для не виртуальных', nullable: true)]
	public readonly int    $run;
	#[OAT\Property(description: 'Фотки. для не виртуальных', items: new OAT\Items(type: 'string'), nullable: true)]
	public readonly ?array $images;
	
	
	/**
	 * @param Car $cars
	 * @param bool $detailed <b>Данные одной машины</b>
	 * @throws Exception
	 */
	public function __construct(Car $car, bool $detailed = false)
	{
		$this->fillFields($car, $detailed);
		$this->tech_details = $this->labeledTechDetails($car, $detailed);
		
		if ($car->type === CarTypeEnum::VIRTUAL->value) {
			$this->pseudo_type = 'virtual';
		} else {
			$this->pseudo_type =
				(
					($car->run <= config('info.fresh_run') && $car->year >= config('info.fresh_year'))
					|| config('app.is_landing')
				)
					? 'fresh' : 'used';
		}
		
		if (!empty($car->equipment_items)) {
			$car->equipment_items = array_filter($car->equipment_items, fn($item) => !is_null($item['name']));
		}
		$eqItems = (empty($car->equipment_items)) ? config('eq_default') : $car->equipment_items;
		
		if (!$detailed) {
			shuffle($eqItems);
			$eqItems = array_slice($eqItems, 0, 6);
		}
		
		$this->equipment_items = $this->prepareEqItems($eqItems);
	}
	
	public function fillFields(Car $car, bool $detailed = false): void
	{
		$reflectionClass = new \ReflectionClass($this);
		foreach ($reflectionClass->getProperties() as $reflectionField) {
			$field = $reflectionField->getName();
			
			/** @psalm-suppress InaccessibleProperty */
			if ($field === 'modification_name') {
				$this->$field = $this->getModificationName($car);
				continue;
			}
			
			if ($field === 'vin' && !empty($car->vin)) {
				$this->$field = substr_replace(substr_replace($car->vin, '****', 12, 4), '**', 4, 2);
				continue;
			}
			
			if ($field === 'color' && !empty($car->color)) {
				$this->$field    = $car->color->label();
				$this->color_rgb = $car->color->rgb();
				continue;
			}
			
			if ($field === 'adv_marginality') {
				$this->$field = $this->setMarginality($car);
				continue;
			}
			
			if ($field === 'equipment_items') {
				continue;
			}
			
			if ($field === 'model_name_displayed') {
				$this->$field = !empty($car->model_name_displayed) ? $car->model_name_displayed : null;
				continue;
			}
			
			if (!isset($car->$field)) {
				continue;
			}
			
			if ($field === 'colors' && !$detailed) {
				$colors = $car->colors;
				srand(crc32($car->car_id));
				$this->colors = (!empty($colors)) ? [$colors[rand(0, count($colors) - 1)]] : [];
				continue;
			}
			
			if ($field === 'gallery') {
				
				if ($detailed) {
					$this->gallery = $car->gallery;
					continue;
				}
				
				$this->gallery = [];
				continue;
			}
			
			
			$this->$field = $car->$field;
		}
		
	}
	
	public function prepareEqItems(array $items): array
	{
		$groups = config('eq_modif_groups.eq_groups');
		
		array_walk(
			$items,
			fn(array &$item) => array_walk($groups, function (array $groupItems, string $groupKey) use (&$item) {
				
				if (in_array($item['key'], $groupItems)) {
					$item['group'] = $groupKey;
				}
			})
		);
		
		$items = array_map(function ($item) {
			if (!isset($item['group'])) {
				$item['group'] = 'Другое';
			}
			return $item;
		}, $items);
		return array_values(array_filter($items, fn($item) => isset($item['group'])));
	}
	
	
	private function labeledTechDetails(Car $car, bool $detailed = false): array
	{
		$techDetails      = [];
		$techDetailsArray = TechDetailsTitle::cases();
		if (!$detailed) {
			$mainTechDetails = [
				TechDetailsTitle::VOLUME_LITRES,
				TechDetailsTitle::ENGINE_TYPE,
				TechDetailsTitle::DRIVE,
				TechDetailsTitle::TRANSMISSION,
				TechDetailsTitle::HORSE_POWER,
				TechDetailsTitle::TIME_TO_100,
			];
			
			$techDetailsArray = array_filter(
				$techDetailsArray,
				fn($item) => in_array($item, $mainTechDetails)
			);
		}
		foreach ($techDetailsArray as $key => $item) {
			$label     = $item->label();
			$typeArray = $item->type();
			
			if ($typeArray['type'] === 'enum' && !is_null($car->{$item->value})) {
				$enum     = $typeArray['enum']::from($car->{$item->value});
				$value    = $enum->label();
				$valueKey = $enum->value;
			} else {
				$value    = $car->{$item->value};
				$valueKey = $value;
			}
			
			$techDetails[$item->value] = [
				'label'     => $label,
				'key'       => $item->value,
				'value'     => $this->prepareJsonValue($value),
				'value_key' => $this->prepareJsonValue($valueKey),
				'group'     => $item->getGroup()['name'],
			];
		}
		
		return array_values($techDetails);
	}
	
	/**
	 * Значения из БД иногда приходят уже массивами, иногда — строкой JSON.
	 */
	private function prepareJsonValue(mixed $value): mixed
	{
		if (empty($value)) {
			return null;
		}

		if (!is_string($value) || !json_validate($value)) {
			return $value;
		}

		$valueArray = json_decode($value, true);
		if (is_array($valueArray)) {
			return array_map(fn($item) => trim($item), $valueArray);
		}
		
		return $value;
	}
	
	private function getModificationName(Car $cars): string
	{
		if (empty($cars->transmission) || $cars->transmission === '0') {
			// В фиде «0» означает «не указано», но в enum такого значения нет.
			throw new Exception('Неизвестная коробка передач у авто ' . $cars->car_id);
		}
		$transmission = TransmissionEnum::from($cars->transmission)->value;
		$engine_type  = EngineTypeEnum::from($cars->engine_type)->label();
		$drive        = DriveEnum::from($cars->drive)->label();
		$litres       = ($cars->volume_litres)
			? number_format($cars->volume_litres, 1, '.')
			: "";
		return "$litres$transmission $engine_type $drive $cars->horse_power л.с.";
	}
	
	private function setMarginality(Car $car): int
	{
		if (!is_null($car->adv_marginality)) {
			return $car->adv_marginality;
		}
		
		return config('info.marginality_default') ?? $car->price;
	}
}