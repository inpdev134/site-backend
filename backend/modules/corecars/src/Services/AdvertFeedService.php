<?php

namespace Advensys\Corecar\Services;

use Advensys\Corecar\DTO\AdvertFeed;
use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Events\AdvFeedEvents;
use Advensys\Corecar\Models\Car;
use App\Exceptions\Reporter;
use AutoDB\Enums\ColorsEnum;
use AutoDB\Enums\EngineTypeEnum;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\ArrayToXml\ArrayToXml;
use Throwable;

class AdvertFeedService
{
	private ?AdvertFeed $dto = null;
	
	/**
	 * @throws Throwable
	 */
	public function generateYmlFeed(AdvertFeed $dto): void
	{
		$this->dto = $dto;
		
		/** @var Collection<Car> $cars */
		$cars = Car::whereIn('source_id', $dto->car_ids)
				   ->get();
		$data = [];
		
		$data['shop'] = [
			'name'       => config('info.company.name'),
			'company'    => config('info.company.name'),
			'url'        => 'https://' . config('info.domain'),
			'categories' => [
				'category' => [
					[
						'_attributes' => ['id' => 90418],
						'_value'      => 'авто / транспорт / автомобили'
					]
				]
			],
			'offers'     => []
		];
		
		foreach ($cars as $car) {
			$data['shop']['offers']['offer'][] = $this->handleYmlOffer($car);
		}
		
		$xmlData = ArrayToXml::convert(
			$data,
			[
				'rootElementName' => 'yml_catalog',
				'_attributes'     => ['date' => Carbon::now()->toDateTimeLocalString() . '+03:00']
			], false, 'UTF-8',
		);
		
		Storage::disk('feeds')->put("feeds/$dto->feed_name.yml.xml", $xmlData);
		
		if (empty($data['shop']['offers'])) {
			throw new Exception("В фиде $dto->feed_name нет авто, которые присутствуют на сайте");
		}
	}
	
	/**
	 * @throws Throwable
	 */
	private function handleYmlOffer(Car $car): array
	{
		$colors       = $car->colors;
		$colors       = array_map(fn($color) => $color['url'], $colors);
		$images       = array_column($colors, 'normal');
		$edition      = ($car->edition) ? "$car->edition " : '';
		$year         = ($car->year_start == $car->generation_name) ? '' : " $car->year_start";
		$modification = number_format(
				$car->volume_litres, 1, '.', ''
			) . ' ' . $car->transmission . ' (' . $car->horse_power . ' л.с.)';
		
		return [
			'_attributes'        => [
				'id'        => $car->car_id,
				'available' => 'true',
				'type'      => "vendor.model",
			],
			'categoryId'         => 90418,
			'market_category_id' => 90418,
			'typePrefix'         => 'Автомобиль',
			// Toyota Land Cruiser Prado, 150 Series Рестайлинг 3 2021
			'name'               => "$car->brand_name $car->model_name, {$edition}$car->generation_name{$year}",
			'url'                => $car->getFrontendLink($this->dto->virtual_all_versions),
			'oldprice'           => $car->base_price,
			'price'              => $car->price,
			'vendor'             => $car->brand_name,
			'currencyId'         => 'RUB',
			'model'              => $car->model_name . ', ' . $car->generation_name . ', ' . $modification,
			'year'               => $car->year_start,
			'description'        => "$car->body_name. $modification, $car->equipment_set_name",
			'picture'            => array_shift($images),
			'store'              => 'true',
			'pickup'             => 'true',
			'delivery'           => 'false',
		];
	}
	
	/**
	 * @throws Throwable
	 */
	public function generateFeed(AdvertFeed $dto): void
	{
		try {
			$this->dto = $dto;
			/** @var Collection<Car> $cars */
			$cars = Car::whereIn('source_id', $dto->car_ids)
					   ->get();
			$data = [];
			
			foreach ($cars as $car) {
				$data['cars']['car'][] = $this->handleCar($car);
			}
			
			$xmlData = ArrayToXml::convert($data, 'data', false, 'UTF-8');
			Storage::disk('feeds')->put("feeds/$dto->feed_name.xml", $xmlData);
			
			if (empty($data['cars'])) {
				throw new Exception("В фиде $dto->feed_name нет авто, которые присутствуют на сайте");
			}
			
			$data = [
				'url'        => "https://$dto->host_name/feeds/$dto->feed_name.xml",
				'count_cars' => count($data['cars']['car']),
			];
			
			AdvFeedEvents::dispatch('success', $data);
			
		} catch (Throwable $exception) {
			Reporter::report($exception, 'adv_feed');
			AdvFeedEvents::dispatch('error', $exception);
			throw $exception;
		}
		
	}
	
	/**
	 * @throws Throwable
	 */
	private function handleCar(Car $car): array
	{
		$this->handleImages($car, $feedImages);
		
		$colorName = $this->getColorName($car);
		
		$engineType = EngineTypeEnum::from($car->engine_type)->label();
		
		$feedData = [
			'unique_id'          => $car->car_id,
			'mark_id'            => $car->brand_name,
			'folder_id'          => $car->model_name . ', ' . $car->generation_name,
			'availability'       => 'В наличии',
			'custom'             => 'Растаможен',
			'state'              => 'Отличное',
			'modification_id'    => number_format(
					$car->volume_litres, 1, '.', ''
				) . ' ' . $car->transmission . ' (' . $car->horse_power . ' л.с.)',
			'complectation_name' => $car->equipment_set_name,
			'body_type'          => $car->body_name,
			'doors_count'        => $car->doors,
			'year'               => Carbon::now()->year,
			'registry_year'      => Carbon::now()->year,
			'owners_number'      => $this->mapOwners($car),
			'color'              => $colorName,
			'oldprice'           => $car->base_price,
			'price'              => $car->price,
			'currency'           => 'RUR',
			'wheel'              => 'левый',
			'url'                => $car->getFrontendLink($this->dto->virtual_all_versions),
			'images'             => $feedImages
		];
		
		if ($car->type !== CarTypeEnum::VIRTUAL->value) {
			$feedData['vin']           = $car->vin;
			$feedData['run']           = $car->run;
			$feedData['year']          = $car->year;
			$feedData['registry_year'] = $car->year;
		}
		
		// Специальные правила скидок только для домена vaz-21.ru: максимальная скидка 39%,
		// остаток делится на три канала (кредит, страховка, трейд-ин).
		if (config('info.domain') === 'vaz-21.ru') {
			if (ceil($car->price * 100 / $car->base_price) > 39) {
				$feedData['max_discount'] = ceil($car->base_price * 0.39);
				$feedData['oldprice']     = $feedData['price'] + $feedData['max_discount'];
			}
			else {
				$feedData['max_discount'] = $car->base_price - $car->price;
			}
			
			$feedData['credit_discount']    = ceil($feedData['max_discount'] / 3);
			$feedData['insurance_discount'] = ceil($feedData['max_discount'] / 3);
			$feedData['tradein_discount']   = ceil($feedData['max_discount'] / 3);
		}
		
		return $feedData;
	}
	
	private function handleImages(Car $car, &$feedImages): void
	{
		$images = array_column($car->images, 'normal');
		$images = ($car->type === CarTypeEnum::VIRTUAL->value)
			? [$this->handleVirtualImages($car, $car->colors)]
			: $images;
		
		foreach ($images as $image) {
			$feedImages['image'][] = $image;
		}
	}
	
	private function handleVirtualImages(Car $car, array $colors): string
	{
		// Если с манагера прилетела картинка для фида, то возвращаем её url
		if ($car->type === CarTypeEnum::VIRTUAL->value && !empty($this->dto->images[$car->source_id])) {
			return $this->dto->images[$car->source_id];
		}
		
		$colors   = array_map(fn($item) => $item['url'], $colors);
		$colorUrl = array_column($colors, 'normal');
		
		return array_shift($colorUrl);
	}
	
	/**
	 * @param Car $car
	 * @return string
	 */
	private function getColorName(Car $car): ?string
	{
		$colors = $car->colors;
		if ($car->type === CarTypeEnum::VIRTUAL->value && !empty($colors)) {
			$firstColor = array_shift($colors);
			
			if ($firstColor['autoru_key'] == 0) {
				return null;
			}
			
			return ColorsEnum::from($firstColor['autoru_key'])->label();
		}
		
		return ($car->color) ? $car->color->label() : null;
	}
	
	private function mapOwners(Car $car): string
	{
		if ($car->type === CarTypeEnum::VIRTUAL->value) {
			return 'Не было владельцев';
		}
		
		return match ($car->owners) {
			0       => 'Не было владельцев',
			1       => 'Один владелец',
			2       => 'Два владельца',
			default => 'Три и более владельцев',
		};
	}
}
