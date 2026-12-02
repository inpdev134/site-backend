<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Advensys\Corecar\Controllers\ImportController;
use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Models\VirtualView;
use App\Filters\CarFilters;
use Advensys\Filters\Exceptions\FilterNotFound;
use Advensys\Filters\FilterHandler;
use App\Exceptions\Reporter;
use App\Response\Meta;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class CarsController extends Controller
{
	/**
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 * @throws FilterNotFound
	 * @throws Exception
	 */
	public function index(string $carPseudoType, string $id): JsonResponse
	{
		$this->setFilter('id', $id);
		
		$filterResult = $this->service->getFilteredData(
			$this->filterHandler,
			detailed: true,
		);
		
		$data = $filterResult->carItems;
		$data = array_shift($data);
		
		if (empty($data)) {
			return response()->json([], status: 404);
		}
		
		if ($carPseudoType !== 'new') {
			return response()->json([
				'data' => $data,
				'meta' => Meta::get(),
			]);
		}
		
		$relatedVersions = $this->service->relatedVersions(
			'model_version_key',
			[$data->model_version_key],
			$data->car_id,
			CarTypeEnum::VIRTUAL
		);
		
		return response()->json([
			'data'             => $data,
			'related_versions' => $relatedVersions,
			'count_fresh'      => $this->service->countFreshByCarId($data->car_id),
			'meta'             => Meta::get(),
		]);
	}
	
	public function countFreshByCarId(string $carId): JsonResponse
	{
		try {
			$result = $this->service->countFreshByCarId($carId);
		} catch (\Throwable $e) {
			Reporter::report($e, 'site');
			return response()->json(['error' => $e->getMessage()], status: 500);
		}
		
		if (is_bool($result) && !$result) {
			return response()->json(['error' => 'Not found'], status: 404);
		}
		
		return response()->json(['data' => $result]);
	}
	
	/**
	 * @throws NotFoundExceptionInterface
	 * @throws ContainerExceptionInterface
	 * @throws FilterNotFound
	 * @throws Exception
	 */
	public function modelVersionForVirtual(string $modelVersionKey): JsonResponse
	{
		$this->filterHandler = new FilterHandler(new CarFilters());
		
		$this->setFilter('model_version_key', $modelVersionKey)
		     ->setFilter('virtual')
		     ->setFilter('order_price');
		
		$filterResult = $this->service->getFilteredData(
			$this->filterHandler,
			limit: $this->service->countVirtualVersions($modelVersionKey),
			detailed: true,
		);
		
		return response()->json([
			'data'        => $filterResult->carItems,
			'count_fresh' => $this->service->countFreshByCarId(modelVersionKey: $modelVersionKey),
			'meta'        => Meta::get(),
		]);
	}
	
	/**
	 * @throws Exception
	 */
	public function relatedCars(string $relatedCarType, string $carId): JsonResponse
	{
		$skip   = $this->request->has('skip') ? (int)$this->request->get('skip') : 0;
		$limit  = $this->request->has('limit') ? (int)$this->request->get('limit') : 8;
		$result = match ($relatedCarType) {
			'used'          => $this->service->relatedCarsForUsed($carId, $skip, $limit),
			'virtual'       => $this->service->relatedCarsForVirtual($carId, $skip, $limit),
			'model-version' => $this->service->relatedCarsForModelVersion($carId, $skip, $limit),
			default         => throw new Exception('Не верный carType'),
		};
		
		return response()->json(array_merge($result, [
			'skip'  => $skip,
			'limit' => $limit
		]));
	}
	
	public function getCarIdFromFrontendLink(Request $request): JsonResponse
	{
		ImportController::checkSecret($request);
		$url      = $request->post('url');
		$url      = parse_url($url, PHP_URL_PATH);
		$mask     = Meta::getMaskFromUrl($url);
		$exploded = explode( '/', trim($url));
		$exploded = array_filter($exploded, fn ($item) => !empty($item));
		if (str_contains($mask, '{CAR_USED_ID}')) {
			$siteCarId = end($exploded);
			$carId     = Car::firstWhere('car_id', $siteCarId)?->source_id;
			
			return response()->json([
				'site_car_id' => $siteCarId,
				'car_id'      => $carId
			]);
		}
		
		if (str_contains($mask, '{MODEL_VERSION_KEY}')) {
			$mvk = end($exploded);
			$model = $exploded[count($exploded) - 1];
			$brand = $exploded[count($exploded) - 2];
			$virtualCar = VirtualView::whereRaw("model_version_key = '$brand-$model-$mvk'")->first();
			
			if (!empty($virtualCar)) {
				return response()->json([
					'site_car_id' => $virtualCar->car_id,
					'car_id'      => $virtualCar->source_id,
				]);
			}
		}
		
		return response()->json([], status: 404);
	}
}
