<?php
declare(strict_types=1);

namespace Advensys\Orders\Http\Controllers;

use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Exceptions\DuplicateByPhoneOrder;
use Advensys\Orders\Exceptions\DuplicateOrder;
use Advensys\Orders\Http\Requests\SendOrderRequest;
use Advensys\Orders\Services\Orders\OrderService;
use App\Exceptions\Reporter;
use AutoDB\Support\Utils;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes\Schema;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use OpenApi\Attributes as OA;

class OrderController extends BaseController
{
	private readonly OrderService $orderService;
	
	/**
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 */
	public function __construct()
	{
		$this->orderService = app()->get(OrderService::class);
	}
	
	#[OA\Post(
		path: "/order",
		operationId: "order",
		summary: "Отправить заявку",
		tags: ["order_endpoints"]
	)]
	#[OA\Parameter(
		ref: '#/components/schemas/FormDataDto'
	)]
	#[OA\Response(
		response: 200,
		description: "Успешное выполнение запроса"
	)]
	#[OA\Response(
		response: 500,
		description: "Что-то пошло не так",
	)]
	/**
	 * @throws DuplicateOrder
	 * @throws \Exception
	 */
	public function __invoke(Request $request): JsonResponse
	{
		$validator = Validator::make($request->all(), [
			'name'  => 'required|string',
			'phone' => 'required|min:18'
		], [
			'name.required'  => 'Не заполнено обязательное поле имя',
			'phone.required' => 'Не заполнено обязательное поле телефон',
			'phone.min'      => 'Поле Номер телефона не содержит в себе нужное количество символов'
		]);
		
		if ($validator->fails()) {
			return response()->json(['error' => $validator->messages()], 400,
				options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		}
		
		try {
			/** @var class-string<FormDataDto> $formDataDtoClass */
			$formDataDtoClass = config('orders.form_data_dto');
			$data             = $request->all();
			$uid              = $request->cookie('_a_uid');
			
			if (!empty($uid)) {
				$data['uid'] = hexdec($uid);
			}
			
			$data     = Utils::convertArrayKeys($data, 'Str::snake');
			
			// Фронт присылает оба варианта написания ключа: латиницей и с кириллической «с».
			unset($data['captha'], $data['iscaptcha'], $data['isсaptcha']);
			
			$formData = $this->orderService->saveFormData(
				new $formDataDtoClass($data),
				$this->getIp($request)
			);
		} catch (DuplicateOrder|DuplicateByPhoneOrder $exception) {
			return response()->json(['error' => $exception->getMessage()], status: 400);
		} catch (\Throwable $e) {
			Reporter::report($e, 'orders');
			return response()->json(['error' => $e->getMessage()], status: 400);
		}
		
		
		return response()->json(['data' => [
			'order_id'      => $formData->id,
			'can_send_goal' => ($formData->canSendGoal) ?? true
		]]);
	}
	
	/**
	 * @param Request $request
	 * @return string|null
	 */
	private function getIp(Request $request): string|null
	{
		$ip = (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))
			? $_SERVER['HTTP_X_FORWARDED_FOR']
			: $request->getClientIp();
		
		if (!empty($ip)) {
			$ipArr = explode(',', $ip);
			$ip    = trim(end($ipArr));
		}
		
		return $ip;
	}
}
