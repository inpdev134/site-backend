<?php

declare(strict_types=1);

namespace Advensys\Corecar\Services;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Filters\FilterEloquentBuilder;
use Advensys\Filters\FilterHandler;
use Advensys\Corecar\DTO\CarItem;
use Advensys\Corecar\FilterResultDto;
use Advensys\Corecar\Utils;
use Exception;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
/**
 * Class CarsService
 * @package Advensys\Corecar\Services
 */
class CarsService
{
	/**
	 * @param FilterHandler $filterHandler
	 * @param int $skip
	 * @param int $limit
	 * @return FilterResultDto
	 *
	 * @psalm-suppress InvalidTemplateParam
	 * @psalm-suppress UndefinedPropertyAssignment
	 * @throws Exception
	 */
	public function getFilteredData(FilterHandler $filterHandler, int $skip = 0, int $limit = 8, bool $detailed = false
	): FilterResultDto {
		
		/** @var FilterEloquentBuilder $carsBuilder */
		$carsBuilder = Car::applyFilter($filterHandler);
		$offset      = $limit * $skip;
		$carsBuilder->select(['*']);
		$sql      = Utils::getSqlFromBuilder($carsBuilder);
		$countAll = (clone $carsBuilder)->count();
		$carsBuilder->limit($limit)
		            ->offset($offset);
		
		if ($detailed) {
			$carsBuilder->addSelect(
				DB::raw(
					'(
					           SELECT aes.equipment_items
					           FROM aggregate_equipments_set aes
					           WHERE aes.model_version_key = c.model_version_key
					           AND c.equipment_set = aes.equipment_set_key
					          ) AS equipment_items'
				)
			);
		}
		
		$query       = $carsBuilder->getQuery();
		$query->from = $query->from . ' AS c';
		$carsBuilder->setQuery($query);
		
		$sql    = Utils::getSqlFromBuilder($carsBuilder);
		$result = $carsBuilder->get()->collect();
		
		return new FilterResultDto($this->fillCarItems($result, $detailed), $countAll, $skip, $limit);
	}
	
	public function countFreshByCarId(?string $carId = null, ?string $modelVersionKey = null): array|false
	{
		if (!is_null($carId)) {
			$car             = Car::find($carId);
			$modelVersionKey = null;
		} else {
			$car = Car::firstWhere('model_version_key', $modelVersionKey);
		}
		
		if (is_null($car)) {
			return false;
		}
		
		$modelVersionKey = ($modelVersionKey) ?? $car->model_version_key;
		
		$versions = Car::where('model_version_key', $modelVersionKey)
		               ->where('type', 'virtual')
		               ->get();
		
		if ($versions->isEmpty()) {
			return false;
		}
		
		$run   = config('info.fresh_run');
		$year  = config('info.fresh_year');
		$query = '';
		foreach ($versions as $carVersion) {
			$query .= <<< SQL
				SELECT '$carVersion->car_id' as car_id, count(*) AS count FROM cars c
        		INNER JOIN cars _c ON _c.car_id = '$carVersion->car_id'
				WHERE c.car_id IN (
				        SELECT car_id FROM cars c2
				                      WHERE c2.model_version_key = _c.model_version_key
				                      AND c2.modification = _c.modification
				                      AND c2.equipment_set = _c.equipment_set
				                      AND c2.run <= $run
				                      AND c2.year >= $year
				                      AND type != 'virtual'
				    )
SQL;
			if ($versions->last()->car_id !== $carVersion->car_id) {
				$query .= PHP_EOL . "UNION ALL" . PHP_EOL;
			}
		}
		
	
		$result = DB::select($query);
		
		return array_column($result, 'count', 'car_id');
	}
	
	public function countVirtualVersions(string $modelVersionKey): int
	{
		return Car::where('model_version_key', $modelVersionKey)
					->where('type', CarTypeEnum::VIRTUAL->value)
					->count();
	}
	
	/**
	 * @throws Exception
	 */
	public function relatedVersions(
		string $field, array $values, string $currentId, ?CarTypeEnum $type = null, bool $detailed = false
	) {
		$result = Car::whereIn($field, $values)
		             ->where('car_id', '!=', $currentId)
		             ->orderBy('price');
		
		if (!is_null($type)) {
			$result = $result->where('type', $type->value);
		}
		$result->select(['*']);
		$result->addSelect(
			DB::raw(
				'(
					           SELECT aes.equipment_items
					           FROM aggregate_equipments_set aes
					           WHERE aes.model_version_key = c.model_version_key
					           AND c.equipment_set = aes.equipment_set_key
					          ) AS equipment_items'
			)
		);
		
		$query       = $result->getQuery();
		$query->from = $query->from . ' AS c';
		$result->setQuery($query);
		
		return $this->fillCarItems($result->get(), $detailed);
	}
	
	/**
	 * @throws Exception
	 */
	public function relatedCarsForUsed(string $carID, int $skip = 0, int $limit = 8): array
	{
		$run                 = config('info.fresh_run');
		$year                = config('info.fresh_year');
		$offset              = $limit * $skip;
		$queryBasePath       = base_path('/backend/modules/corecars/queries/RelatedUsed');
		$relatedUsedSubQuery = file_get_contents("$queryBasePath/related_used.sql");
		$relatedUsedSubQuery = strtr($relatedUsedSubQuery, [
			'{CAR_ID}' => "'$carID'",
		]);
		DB::select("SELECT COUNT(*) INTO @count_all FROM ($relatedUsedSubQuery) AS _c;");
		
		$queryString = <<< SQL
						SELECT res.*
						FROM ($relatedUsedSubQuery) AS res
						WHERE res.type != 'virtual'
					    ORDER BY res.r, res.year DESC
					    LIMIT $limit
					    OFFSET $offset;
SQL;
		
		return $this->relatedQueryResult($queryString);
	}
	
	/**
	 * @throws Exception
	 */
	public function relatedCarsForModelVersion(string $modelVersionKey, int $skip = 0, int $limit = 8): array
	{
		$run                = config('info.fresh_run');
		$year               = config('info.fresh_year');
		$offset             = $limit * $skip;
		$queryBasePath      = base_path('/backend/modules/corecars/queries/RelatedModelVersion');
		$relatedMVKSubQuery = file_get_contents("$queryBasePath/related_model_version.sql");
		$relatedMVKSubQuery = strtr($relatedMVKSubQuery, [
			'{MODEL_VERSION_KEY}' => "'$modelVersionKey'",
			'{RUN}'               => $run,
			'{YEAR}'              => $year,
		
		]);
		DB::select("SELECT COUNT(*) INTO @count_all FROM ($relatedMVKSubQuery) AS _c;");
		
		$queryString = <<< SQL
						SELECT res.*
						FROM ($relatedMVKSubQuery) AS res
					    ORDER BY res.r, res.price
					    LIMIT $limit
					    OFFSET $offset;
SQL;
		
		return $this->relatedQueryResult($queryString);
	}
	
	/**
	 * @throws Exception
	 */
	public function relatedCarsForVirtual(string $carID, int $skip = 0, int $limit = 8): array
	{
		$run                         = config('info.fresh_run');
		$year                        = config('info.fresh_year');
		$offset                      = $limit * $skip;
		$queryBasePath               = base_path('/backend/modules/corecars/queries/RelatedByVirtual');
		$freshByCurrentVersion       = file_get_contents("$queryBasePath/fresh_by_current_version.sql");
		$freshByCurrentModification  = file_get_contents("$queryBasePath/fresh_by_current_modification.sql");
		$freshByCurrentEquipmentSet  = file_get_contents("$queryBasePath/fresh_by_current_equipment_set.sql");
		$virtualByExcludedEqSubquery = file_get_contents("$queryBasePath/virtual_by_excluded_eq_subquery.sql");
		$freshByPrice                = file_get_contents("$queryBasePath/fresh_by_price.sql");
		
		$subQuery = [];
		$query    = [];
		foreach ([
			         $freshByCurrentVersion,
			         $freshByCurrentModification,
			         $freshByCurrentEquipmentSet,
		         ] as $_query) {
			$subQuery[] = strtr($_query, [
				'{SELECT_STRING}' => 'c.equipment_set',
				'{CAR_ID}'        => "'$carID'",
				'{RUN}'           => $run,
				'{YEAR}'          => $year,
			]);
		}
		
		$subQueryString = implode(PHP_EOL . 'UNION' . PHP_EOL, $subQuery);
		
		foreach ([
			         $freshByCurrentVersion,
			         $freshByCurrentModification,
			         $freshByCurrentEquipmentSet,
			         $virtualByExcludedEqSubquery,
			         $freshByPrice,
		         ] as $key => $_query) {
			$query[] = strtr($_query, [
				'{SELECT_STRING}'         => "c.*, $key AS r",
				'{CAR_ID}'                => "'$carID'",
				'{SUB_QUERY_EQ_EXCLUDED}' => $subQueryString,
				'{RUN}'                   => $run,
				'{YEAR}'                  => $year,
			]);
		}
		
		$queryString = implode(PHP_EOL . 'UNION' . PHP_EOL, $query);
		
		DB::select("SELECT COUNT(*) INTO @count_all FROM ($queryString) AS _c;");
		
		$queryString = <<< SQL
						SELECT res.*
						FROM ($queryString) AS res
						ORDER BY res.r, res.price
				        LIMIT $limit
						OFFSET $offset
SQL;
		
		return $this->relatedQueryResult($queryString);
	}
	
	/**
	 * @throws Exception
	 */
	private function relatedQueryResult(string $query): array
	{
		$result   = DB::select($query);
		$countAll = DB::selectOne("SELECT @count_all as count;");
		$result   = array_map(fn($items) => Car::fillWithCast((array)$items), $result);
		
		return [
			'data'     => $this->fillCarItems(collect($result)),
			'countAll' => $countAll->count
		];
	}
	
	
	private function getCarsCount(Builder|FilterEloquentBuilder $query, bool $isVirtual = false): int
	{
		$carsTable = ($isVirtual) ? Car::VIRTUAL_VIEW_NAME : Car::TABLE_NAME;
		$_cars     = clone $query;
		$count     = DB::table("$carsTable")
		               ->selectRaw('count(*) as count')
		               ->fromSub($_cars, 'res_count')
		               ->pluck('count')
		               ->first();
		
		return ($count) ?? 0;
	}
	
	/**
	 * @param bool $isUsed
	 * @return Collection
	 *
	 * @psalm-suppress LessSpecificReturnStatement
	 * @psalm-suppress MoreSpecificReturnType
	 * @psalm-suppress UndefinedMagicPropertyFetch
	 */
	public function getAllBrands(FilterHandler $filterHandler, bool $virtual = false): array
	{
		$virtual = (int)$virtual;
		//return Cache::rememberForever("getAllBrands$virtual", function () use ($virtual, $filterHandler): array {
		$carsTable   = Car::TABLE_NAME;
		$carsBuilder = Car::applyFilter($filterHandler);
		$subQuery    = Utils::getSqlFromBuilder($carsBuilder);
		$result      = DB::select(
			"SELECT
							    brand AS `key`,
							    brand_name AS name,
							    IF ($virtual, (SELECT count(*) FROM virtual_view c WHERE c.brand = cars.brand), COUNT(*)) as count
								FROM ($subQuery) AS cars
								WHERE (cars.type = 'virtual') = $virtual
								GROUP BY brand"
		);
		
		array_walk($result, [self::class, 'keyNameValueToSelect']);
		
		return $result;
		//	});
	}
	
	
	/**
	 * @throws Exception
	 */
	public function keyNameValueToSelect(array|object &$value): void
	{
		if (is_array($value)) {
			$value = (object)$value;
		}
		
		if (empty($value->name) || empty($value->key)) {
			throw new Exception('Объект не содержит поле name или key');
		}
		
		$value = array_filter([
			'label' => $value->name,
			'value' => $value->key,
			'count' => ($value->count) ?? null,
		], fn($item) => !is_null($item));
	}
	
	/**
	 * @param Collection<int, Car>|Collection<array-key, Collection<array-key, Car>&static> $result
	 * @return array
	 * @throws Exception
	 */
	private function fillCarItems(Collection $result, bool $detailed = false): array
	{
		$outputData = [];
		
		foreach ($result as $cars) {
			$outputData[] = new CarItem($cars, $detailed);
		}
		
		return $outputData;
	}
}
