<?php

namespace Advensys\Orders\CrmExportProviders;

use Advensys\Corecar\Models\Car;
use Advensys\Orders\Models\FormData;
use Illuminate\Support\Arr;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use JetBrains\PhpStorm\ExpectedValues;
use Throwable;

class AcrmV1 implements CrmProviderInterface
{
	public const METHOD                   = 'get';
	public const SECRET_FIELD_NAME        = 'secret';
	public const FROM_DATETIME_FIELD_NAME = 'from';
	
	/**
	 * @throws Exception
	 */
	public function __construct(private readonly Request $request)
	{
		$this->validate();
	}
	
	#[ExpectedValues(['json', 'xml'])]
	public function responseFormat(): string
	{
		return 'json';
	}
	
	public function getExportData(): array
	{
		return $this->assemblyResponseData($this->request->get(self::FROM_DATETIME_FIELD_NAME));
	}
	
	/**
	 * @param string $fromString
	 * @return array
	 *
	 * @psalm-suppress ArgumentTypeCoercion
	 */
	private function assemblyResponseData(string $fromString): array
	{
		$rawData = FormData::with('client')
		                   ->where('created_at', '>=', $fromString)
		                   ->get();
		$data    = clone $rawData;
		$result  = $data->transform(function (FormData $formData) {
			
			$carId = Arr::get($formData->data, 'car_id');
			/** @var Car|null $car */
			$car = Car::find($carId);
			
			$firstUtm  = Arr::get($formData->data, 'tracking.utm.first_utm', []);
			$uid       = Arr::get($formData->data, 'uid');
			$ymGoal    = Arr::get($formData->data, 'tracking.ym_goal');
			$orderPage = Arr::get($formData->data, 'page_route');
			
			return [
				'type'                => $formData->order_type->value,
				'created_at'          => Carbon::parse($formData->created_at)->format('Y-m-d H:i:s'),
				'source_object_id'    => $formData->id,
				'client_ip'           => $formData->client->ip,
				'client_first_name'   => $formData->name,
				'client_phone_number' => $formData->phone,
				'referrer'            => $formData->virtual_referer,
				'entry_point'         => $formData->virtual_entry_point,
				'car_price'           => $formData->virtual_price,
				'ym_client_id'        => $formData->client->ym_client_id,
				'site_car_id'         => $carId,
				'car_id'              => $car?->source_id,
				'car_link'            => $car?->getFrontendLink(),
				'first_utm'           => $firstUtm,
				'comment'             => $this->assemblyComment($formData, $car),
				'uid'                 => $uid,
				'ym_goal'             => $ymGoal,
				'order_page'          => $orderPage,
			];
		})->toArray();
		
		if (!empty($result)) {
			FormData::whereIn('id', $rawData->pluck('id')->toArray())->update(['status' => 'exported']);
		}
		
		return $result;
	}
	
	/**
	 * @throws Throwable
	 */
	private function assemblyComment(FormData $formData, ?Car $car = null): string
	{
		if (is_null($car)) {
			return '';
		}
		
		$carLink = $car->getFrontendLink();
		
		return "$carLink";
	}
	
	/**
	 * @throws Exception
	 */
	private function validate(): void
	{
		if ($this->request->get(self::SECRET_FIELD_NAME) !== config('orders.crm_secret')) {
			throw new Exception('Неверный секретный ключ');
		}
		
		if (!$this->request->has(self::FROM_DATETIME_FIELD_NAME)) {
			throw new Exception("Не передан параметр From Datetime");
		}
	}
}
