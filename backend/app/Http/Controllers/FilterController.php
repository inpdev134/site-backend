<?php

namespace App\Http\Controllers;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Services\FilterService;
use Advensys\Corecar\Services\ImageService;
use Advensys\Filters\Exceptions\FilterNotFound;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use OpenApi\Attributes as OA;
use OpenApi\Attributes\Schema;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Illuminate\Support\Facades\Cache;
use SmartStorage\CommandsEnum;
use SmartStorage\ImageSizesEnum;
use SmartStorage\SmartStorageClient;
use SmartStorage\SmartStorageObjectIdTypeFlag as StorageFlag;

class FilterController extends Controller
{
	#[OA\Get(
		path: "/filter-data",
		operationId: "filter_result",
		summary: "Получить список авто по заданным фильтрам",
		tags: ["filter_endpoints"]
	)]
	#[OA\Parameter(
		name: "car_type",
		description: "Тип авто",
		in: "query",
		required: true,
		schema: new Schema(
			type: "string",
			enum: CarTypeEnum::class
		),
		example: "used"
	)]
	#[OA\Parameter(
		name: "meta",
		description: "Команда бэку добавить мета-теги в ответ. Передать надо урл страницы для которой нужны мета-теги",
		in: "query",
		required: false,
		schema: new Schema(
			type: "string"
		),
		example: "/used/kia/rio/kia-rio-iv-hatchback-x-line-5/1946"
	)]
	#[OA\Parameter(
		name: "brand",
		description: "Бренд",
		in: "query",
		required: true,
		schema: new Schema(type: "string"),
		example: "audi"
	)]
	#[OA\Parameter(
		name: "model",
		description: "Модель",
		in: "query",
		required: false,
		schema: new Schema(type: "string"),
		example: "a1"
	)]
	#[OA\Parameter(
		name: "car",
		description: "Модель-версия (model_version_key)",
		in: "query",
		required: false,
		schema: new Schema(type: "string"),
		example: "audi-a1-i-res-hatchback-3"
	)]
	#[OA\Parameter(
		name: "used_id",
		description: "ID бу машины, только если car_type = used",
		in: "query",
		schema: new Schema(type: "int"),
		example: 1239
	)]
	#[OA\Parameter(
		name: "skip",
		description: "Для пагинации, начинается с 0",
		in: "query",
		schema: new Schema(
			type: "int"
		),
		example: 0
	)]
	#[OA\Parameter(
		name: "limit",
		description: "Для пагинации, сколько выводить тачек",
		in: "query",
		schema: new Schema(
			type: "int"
		),
		example: 8
	)]
	#[OA\Response(
		response: 200,
		description: "Успешное выполнение запроса",
		content: new OA\JsonContent(allOf: [
			new Schema(type: 'array', items: new OA\Items(ref: '#/components/schemas/CarItem'))
		])
	)]
	#[OA\Response(
		response: 500,
		description: "Что-то пошло не так",
	)]
	/**
	 * @param Request $request
	 * @return JsonResponse
	 * @throws ContainerExceptionInterface
	 * @throws FilterNotFound
	 * @throws NotFoundExceptionInterface
	 * @throws Exception
	 */
	public function result(Request $request): JsonResponse
	{
		$data = $request->all();
		$this->loopSetFilter($data);
		
		return response()->json($this->extractData(json: true));
	}
	
	#[OA\Get(
		path: "/list-for-filter",
		operationId: "list-for-filter",
		summary: "Получить данные для фильтров",
		tags: ["filter_endpoints"]
	)]
	
	#[OA\Parameter(
		name: "car_type",
		description: "Тип авто",
		in: "query",
		required: true,
		schema: new Schema(
			type: "string",
			enum: CarTypeEnum::class
		),
		example: "used"
	)]
	
	#[OA\Parameter(
		name: "brand",
		description: "Бренд",
		in: "query",
		required: true,
		schema: new Schema(type: "string"),
		example: "audi"
	)]
	
	#[OA\Parameter(
		name: "model",
		description: "Модель",
		in: "query",
		required: false,
		schema: new Schema(type: "string"),
		example: "a1"
	)]
	
	#[OA\Response(
		response: 200,
		description: "Успешное выполнение запроса",
		content: new OA\JsonContent(allOf: [
			new Schema(type: 'array', items: new OA\Items(type: 'object'))
		])
	)]
	#[OA\Response(
		response: 500,
		description: "Что-то пошло не так",
	)]
	/**
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 * @throws FilterNotFound
	 * @throws Exception
	 */
	public function list(Request $request): JsonResponse
	{
		ini_set('memory_limit', '1024M');
		
		$service = new FilterService();
		$data    = $request->all();
		$this->loopSetFilter($data);
		
		$filterData = $this->filterHandler->getArrayFiltersAttributes();
		
		$filterData = array_filter($filterData, fn ($item) => !in_array($item['name'], ['fresh', 'not_fresh', 'hot_offer']));
		$pseudoType = $data['car_type'];
		
		$checkCache = array_filter($filterData, fn ($item) => $item['name'] === 'brand');
		
		
//		if (empty($checkCache)) {
//			$result = Cache::rememberForever(
//				'list-for-filter-' . (string)$request->get('car_type'),
//				fn() => $service->getListDataForFilters($this->filterHandler, $pseudoType)
//			);
//		} else {
			
			$cacheKey = md5(json_encode($filterData));
			
			$result = Cache::rememberForever(
				$cacheKey,
				fn() => $service->getListDataForFilters($this->filterHandler, $pseudoType)
			);

//			$result = $service->getListDataForFilters($this->filterHandler, $pseudoType);
//		}
		
		$output               = [];
		$output['data']       = $result;
		
		return response()->json($output);
	}
	
	#[OA\Get(
		path: "/filter/get-all-brands",
		operationId: "get-all-brands",
		summary: "Получить список брендов",
		tags: ["filter_endpoints"]
	)]
	
	#[OA\Response(
		response: 200,
		description: "Успешное выполнение запроса",
		content: new OA\JsonContent(allOf: [
			new Schema(type: 'array', items: new OA\Items(type: 'object'))
		])
	)]
	#[OA\Response(
		response: 500,
		description: "Что-то пошло не так",
	)]
	public function getAllBrands(Request $request): JsonResponse
	{
		$route   = Route::current();
		$carType = $route->parameter('car_type') ?? $request->get('car_type');
		
		if (str_contains($carType, '-cars')) {
			$carType = str_replace('-cars', '', $carType);
		}
		
		$virtual = match ($carType) {
			'new'   => true,
			default => false
		};
		
		$dataArray = Cache::rememberForever($carType, function() use ($virtual) {
			$dataArray = $this->service->getAllBrands($this->filterHandler, $virtual);
			$domain    = config('info.domain');
			return array_map(function (array $item) use ($domain) {
				
				$objectId = SmartStorageClient::getObjectId(
					$item['value'], StorageFlag::LOGO
				);
				
				$commands = CommandsEnum::SIZE_THUMB_RECT->value;
				
				if (config('info.is_dark')) {
					$commands = CommandsEnum::SIZE_THUMB_RECT->value | CommandsEnum::INVERT_COLOR->value;
				}
				
				$crypt	= SmartStorageClient::query($domain, $commands, $objectId)->url();
				
				$item['logo_path'] = "https://scdn.adsys.me/$domain/$crypt.png";
				
				return $item;
			}, $dataArray);
		});
		
		return response()->json(['data' => array_values($dataArray)]);
	}
	
	
	/**
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 * @throws FilterNotFound
	 */
	private function loopSetFilter(array $data, ?string $_name = null): void
	{
		foreach ($data as $name => $param) {
			if (is_array($param)) {
				$this->loopSetFilter($param, $name);
				continue;
			}
			$name = ($_name) ?? $name;
			$this->setFilter($name, ($param) ?? []);
		}
	}
}
