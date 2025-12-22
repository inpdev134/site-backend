<?php

namespace Advensys\Orders\CrmExportProviders;

use Advensys\Corecar\Models\Car;
use Advensys\Orders\Models\FormData;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use JetBrains\PhpStorm\ExpectedValues;

class AntonCRM implements CrmProviderInterface
{
	public const METHOD                   = 'post';
	public const SECRET_FIELD_NAME        = 'token';
	public const FROM_DATETIME_FIELD_NAME = 'last_request_date';
	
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
	
	private function assemblyResponseData(string $fromString): array
	{
		$rawData = FormData::with('client')
		                   ->where('created_at', '>', $fromString)
		                   ->get();
		$data    = clone $rawData;
		
		
		$result = $data->transform(function (FormData $formData) {
			$phone = preg_replace('/\D/', '',$formData->phone);
			
			$result = [
				'external_object_id' => $formData->id,
				'created'            => Carbon::parse($formData->created_at)->format('Y-m-d H:i:s'),
				'ip_address'         => $formData->client->ip,
				'model_version_key'  => '',
				'car_cost'           => 0,
				'first_name'         => $formData->name,
				'mobile_tel'         => ltrim($phone, '7'),
				'referer'            => $formData->virtual_referer,
				'brand'              => '',
				'model'              => ''
			
			
			];
			
			if (empty($formData?->virtual_car_id)) {
				return $result;
			}
			$car = Car::find($formData?->virtual_car_id);
			
			if (empty($car)) {
				return $result;
			}
			
			$result['model_version_key'] = $car->model_version_key;
			$result['car_cost']          = $car->price;
			$result['brand']             = $car->brand_name;
			$result['model']             = $car->model_name;
			
			
			return $result;
		})->toArray();
		
		if (!empty($result)) {
			FormData::whereIn('id', $rawData->pluck('id')->toArray())->update(['status' => 'exported']);
		}
		
		return $result;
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