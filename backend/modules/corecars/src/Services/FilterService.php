<?php

namespace Advensys\Corecar\Services;

use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Utils;
use Advensys\Filters\FilterEloquentBuilder;
use Advensys\Filters\FilterHandler;
use AutoDB\Enums\DriveEnum;
use AutoDB\Enums\EngineTypeEnum;
use AutoDB\Enums\TransmissionEnum;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Facades\Log;

class FilterService
{
	/**
	 * @throws Exception
	 *
	 */
	public function getListDataForFilters(FilterHandler $filterHandler, string $pseudoType): array
	{
		$query           = Car::applyFilter($filterHandler);
		if ($pseudoType === 'new') {
			$_query       = $query->getQuery();
			$_query->from = Car::VIRTUAL_VIEW_NAME . ' AS c';
			$query->setQuery($_query);
		}
		$aggregateResult = $this->aggregateResult($query);
		
		$sql = Utils::getSqlFromBuilder($query);
		
		$data            = $query->get();
		
		/** @psalm-suppress ArgumentTypeCoercion */
		return [
			'models'           => array_values(
				$data->unique('model')->transform(function (Car $item, int $key) use ($data) {
					return [
						'model'      => $item->model,
						'model_name' => $item->model_name,
						'count'      => $data->where('model', $item->model)->count(),
					];
				})->toArray()
			),
	
			'generations'      => array_values(
				$data->unique('generation')->transform(function (Car $item, int $key) use ($data) {
					return [
						'generation'      => $item->generation,
						'generation_name' => $item->generation_name,
						'count'           => $data->where('generation', $item->generation)->count(),
					];
				})->toArray()
			),
	
			'engine_type'      => array_values(
				$data->unique('engine_type')->transform(function (Car $item, int $key) use ($data) {
					return [
						'engine_type'       => $item->engine_type,
						'engine_type_label' => EngineTypeEnum::from($item->engine_type)->label(),
						'count'             => $data->where('engine_type', $item->engine_type)->count(),
					];
				})->toArray()
			),
			
			'transmission'      => array_values(
				$data->unique('transmission')->transform(function (Car $item, int $key) use ($data) {
					return [
						'transmission'       => $item->transmission,
						'transmission_label' => TransmissionEnum::from($item->transmission)->label(),
						'count'             => $data->where('transmission', $item->transmission)->count(),
					];
				})->toArray()
			),
			
			'drive'      => array_values(
				$data->unique('drive')->transform(function (Car $item, int $key) use ($data) {
					return [
						'drive'       => $item->drive,
						'drive_label' => DriveEnum::from($item->drive)->label(),
						'count'             => $data->where('drive', $item->drive)->count(),
					];
				})->toArray()
			),
			
			
			'aggregate_values' => $aggregateResult
		];
	}
	
	/**
	 * @throws Exception
	 */
	private function aggregateResult(FilterEloquentBuilder $query): array
	{
		$result = Car::query()
		             ->select([
			                 DB::raw('MIN(price) as min_price'),
			                 DB::raw('MAX(price) as max_price'),
			                 DB::raw('MIN(owners) as min_owners'),
			                 DB::raw('MAX(owners) as max_owners'),
			                 DB::raw('MIN(run) as min_run'),
			                 DB::raw('MAX(run) as max_run'),
			                 DB::raw('MIN(year) as min_year'),
			                 DB::raw('MAX(year) as max_year'),
			                 DB::raw('count(*) as count'),
			                 DB::raw("CONCAT('[', GROUP_CONCAT(DISTINCT year), ']') as years_array")
		                 ])->fromSub($query, 'result');
//
//		$sql = Utils::getSqlFromBuilder($result);
		
		$result = $result->first();
		
		if (is_null($result)) {
			throw new Exception('Result is null');
		}
		
		return $result->toArray();
	}
}
