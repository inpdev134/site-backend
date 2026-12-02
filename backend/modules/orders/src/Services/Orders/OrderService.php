<?php
declare(strict_types=1);

namespace Advensys\Orders\Services\Orders;


use Advensys\Corecar\Models\Car;
use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Exceptions\DuplicateByPhoneOrder;
use Advensys\Orders\Exceptions\DuplicateOrder;
use Advensys\Orders\Models\ClientInfo;
use Advensys\Orders\Models\FormData;
use App\Exceptions\Reporter;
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

	/**
	 * Фронт использует флаг can_send_goal, чтобы не отправлять цели аналитики
	 * для повторных заявок с одного номера за последние 7 дней.
	 */
	private function checkCanSendGoal(FormData $formData): bool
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

			// IP тестового стенда интеграции: для него лимит на клиента не применяется.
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
	/**
	 * Не даёт оставить более 2 заявок с одного телефона в течение суток.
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
		$car  = !empty($formDataDto->car_id) ? Car::find($formDataDto->car_id) : null;
		$data = (new PlexPayloadBuilder())->build($formDataDto, $formDataModel, $car);

		$response = Http::withHeaders([
			'Authorization' => 'Bearer ' . config('plex.bearer_token'),
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
		])->post((string) config('plex.url', 'https://app.plex-crm.ru/api/v3/contact/form'), $data);

		if ($response->getStatusCode() === Response::HTTP_CREATED) {
			$formDataModel->status = 'exported';
			$formDataModel->save();
		}

		$res = $response->getBody()->getContents();

		if (!empty($res)) {
			file_put_contents(storage_path('/plex_response'), $res, FILE_APPEND);
		}
	}
}
