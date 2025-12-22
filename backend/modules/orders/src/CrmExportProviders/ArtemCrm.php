<?php

namespace Advensys\Orders\CrmExportProviders;

use Advensys\Corecar\Models\Car;
use Advensys\Orders\Models\FormData;
use Arr;
use AutoDB\Models\ModelVersion;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use JetBrains\PhpStorm\ExpectedValues;

class ArtemCrm implements CrmProviderInterface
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
		$result = $data->transform(function (FormData $formData) {
			
			$result = [
				'type'                => $formData->order_type->value,
				'created_at'          => Carbon::parse($formData->created_at)->format('Y-m-d H:i:s'),
				'source_object_id'    => $formData->id,
				'client_ip'           => $formData->client->ip,
				'client_first_name'   => $formData->name,
				'client_phone_number' => $formData->phone,
				'referrer'            => $formData->virtual_referer,
				'entry_point'         => $formData->virtual_entry_point,
				'car_price'           => $formData->virtual_price,
				'comment'             => $this->assemblyComment($formData),
			];
			
			
			if (!empty($formData->model_version_key)) {
				
				/** @var ModelVersion $modelVersion */
				$modelVersion = ModelVersion::query()
				                            ->firstWhere('model_versions.key', $formData->model_version_key);
				
				$result += [
					'car_brand' => $modelVersion->brand->name,
					'car_model' => $modelVersion->model->name,
				];
			}
			
			return $result;
		})->toArray();
		
		if (!empty($result)) {
			FormData::whereIn('id', $rawData->pluck('id')->toArray())->update(['status' => 'exported']);
		}
		
		return $result;
	}
	
	/**
	 * @throws \Throwable
	 */
	private function assemblyComment(FormData $formData): string
	{
//		$commentArray = array_merge($formData->data, [
//			'Url' => route($formData->page_route, $formData->page_route_params, absolute: true)
//		]);

//		$commentArray = Utils::convertArrayKeys($commentArray, 'strtr', [
//			'run'    => 'Пробег',
//			'year'   => 'Год',
//			'color'  => 'Цвет',
//			'owners' => 'Владельцы',
//		]);
		
		$carId = Arr::get($formData->data, 'car_id');
		
		if (is_null($carId)) {
			return '';
		}
		
		$car = Car::find($carId);
		
		if (is_null($car)) {
			return '';
		}

		$carLink  = $car->getFrontendLink();
		
		return "$carLink   " . PHP_EOL . " car_id = $carId";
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
