<?php
declare(strict_types=1);

namespace Advensys\Orders\Services\Orders;


use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Exceptions\DuplicateByPhoneOrder;
use Advensys\Orders\Exceptions\DuplicateOrder;
use Advensys\Orders\Models\ClientInfo;
use Advensys\Orders\Models\FormData;
use App\Exceptions\Reporter;
use AutoDB\Enums\ColorsEnum;
use AutoDB\Enums\EngineTypeEnum;
use AutoDB\Enums\TransmissionEnum;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class OrderService
{
	/**
	 * @param FormDataDto $data
	 * @param string|null $ip
	 * @throws DuplicateOrder
	 * @throws Exception
	 */
	public function saveFormData(FormDataDto $formDataDto, ?string $ip): FormData
	{
		$client = $this->saveClientInfo($formDataDto, $ip);
		
		if (!empty($formDataDto->car_id)) {
			$checkCar = Car::find($formDataDto->car_id);
			if (is_null($checkCar)) {
				$formDataDto->car_id = null;
			}
		}
		
		$dataForStore = array_merge(
			['data' => $formDataDto->toArray()],
			[
				'client_id'  => $client->id,
				'name'       => $formDataDto->name,
				'phone'      => $formDataDto->phone,
				'form_type'  => $formDataDto->form_type,
				'order_type' => $formDataDto->order_type,
			]
		);
		
		$formData = FormData::create($dataForStore);
		
		if (empty($formData)) {
			throw new Exception('Не удалось записать данные заявки');
		}
		
		/** @var FormData $formData */
		$formData = $formData->refresh();
		if (config('plex.plex')) {
			try {
				$this->plex($formDataDto, $formData);
			} catch (\Throwable $exception) {
				Reporter::report($exception, 'orders_plex');
			}
		}
		
		$formData->canSendGoal = $this->checkCanSendGoal($formData);
		
		return $formData;
	}
	
	private function checkCanSendGoal($formData): bool
	{
		return FormData::where("phone", $formData->phone)
		               ->where('id', '!=', $formData->id)
		               ->where('created_at', '>=', Carbon::now()->subDays(7)->toDateTimeString())
		               ->count() === 0;
	}
	
	/**
	 * @throws DuplicateOrder
	 * @throws Exception
	 */
	private function saveClientInfo(FormDataDto $data, ?string $ip): ClientInfo
	{
		/** @var ClientInfo|null $client */
		$client = ClientInfo::firstOrCreate([
			'ym_client_id' => $data->ym_client_id,
		], [
			'referer'     => $data->referer,
			'entry_point' => $data->entry_point,
			'ip'          => $ip
		]);
		
		if (is_null($client)) {
			throw new Exception('$client is null');
		}
		
		if (app()->isProduction()) {
			$this->checkDuplicateByPhone($data);
			
			if ($ip !== '45.91.67.138') {
				$this->checkDuplicate($client);
			}
		}
		
		return $client;
	}
	
	/**
	 * Не даёт оставить более 2 заявок в день
	 *
	 * @throws DuplicateOrder
	 */
	private function checkDuplicate(ClientInfo $client): void
	{
		$formDataCheck = FormData::query()
		                         ->where("client_id", $client->id)
		                         ->whereBetween('created_at', [Carbon::now()->startOfDay(), Carbon::now()->endOfDay()])
		                         ->orderBy('created_at')
		                         ->count();
		
		if ($formDataCheck >= 2) {
			throw new DuplicateOrder();
		}
	}
	
	/**
	 * @throws DuplicateByPhoneOrder
	 */
	private function checkDuplicateByPhone(FormDataDto $data): void
	{
		$formDataCheck = FormData::query()
		                         ->where("phone", $data->phone)
		                         ->whereBetween('created_at', [Carbon::now()->startOfDay(), Carbon::now()->endOfDay()])
		                         ->orderBy('created_at')
		                         ->count();
		
		if ($formDataCheck >= 2) {
			throw new DuplicateByPhoneOrder();
		}
		
	}
	
	/**
	 * @throws ConnectionException
	 */
	private function plex(FormDataDto $formDataDto, FormData $formDataModel): void
	{
		$car = !empty($formDataDto->car_id) ? Car::find($formDataDto->car_id) : null;
		
		$data = [
			'type'     => 'bank',
			'source'   => [
				'dealerId'  => config('plex.dealer_id'),
				'websiteId' => config('plex.website_id'),
			],
			'dateTime' => Carbon::parse($formDataModel->created_at)->setTimezone('UTC')->format('Y-m-d H:i:s'),
			'values'   => [
				'clientName'  => $formDataDto->name,
				'clientPhone' => $formDataDto->phone,
			],
			'offer'    => [
				'condition' => $this->plexCondition($car),
				'url'       => $formDataDto->page_route
			],
		];
		
		if (!empty($car)) {
			$data['offer']['mark']          = $car->brand_name;
			$data['offer']['model']         = $car->model_name;
			$data['offer']['generation']    = $car->generation_name;
			$data['offer']['bodyType']      = $car->body_name;
			$data['offer']['modification']  = $car->modification_name;
			$data['offer']['complectation'] = $car->equipment_set_name;
			$data['offer']['engineType']    = EngineTypeEnum::from($car->engine_type)->label();
			$data['offer']['enginePower']   = $car->horse_power;
			$data['offer']['engineVolume']  = $car->volume_litres;
			$data['offer']['gearbox']       = TransmissionEnum::from($car->transmission)->label();
			$data['offer']['price']         = $car->price;
			$data['offer']['year']          = $car->year;
			$data['offer']['run']           = $car->run;
			$data['offer']['color']         = ($car->color) ? $car->color->label() : '';
			$data['offer']['owners']        = (string)$car->owners;
		}
		
		$response = Http::withHeaders([
			'Authorization' => 'Bearer ' . config('plex.bearer_token'),
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
		])->post('https://app.plex-crm.ru/api/v3/contact/form', $data);
		
		if ($response->getStatusCode() === Response::HTTP_CREATED) {
			$formDataModel->status = 'exported';
			$formDataModel->save();
		}
		
		$res = $response->getBody()->getContents();
		
		if (!empty($res)) {
			file_put_contents(storage_path('/plex_response'), $res, FILE_APPEND);
		}
	}
	
	private function plexCondition(?Car $car = null): string
	{
		if (empty($car)) {
			return 'new';
		}
		
		if ($car->type === CarTypeEnum::VIRTUAL->value) {
			return 'new';
		}
		
		if ($car->year >= (int)config('info.fresh_year') && $car->run <= (int)config('info.fresh_run')) {
			return 'new';
		}
		
		return 'used';
	}
}
