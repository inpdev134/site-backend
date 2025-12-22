<?php

namespace Advensys\Corecar;

use Advensys\Corecar\Models\Car;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Utils
{
	/**
	 * @throws Exception
	 */
	public static function convertArrayKeys($sourceArray, callable $method, ...$args): array
	{
		if (empty($args))
			$args[] = 'key';
		elseif (!in_array('key', $args))
			throw new Exception('В аргументах метода нет параметра key');

		$resultArray = [];
		foreach ($sourceArray as $key => $item)
		{
			$_args = array_map(function($_item) use ($key) {
				if ($_item === 'key') return $key;
				return $_item;
			},$args);
			$_key = call_user_func_array($method, $_args);

			if (is_array($item)) {
				$resultArray[$_key] = call_user_func_array(self::convertArrayKeys(...), array_merge([$item, $method], $args));
				continue;
			}
			$resultArray[$_key] = $item;
		}

		return $resultArray;
	}

	public static function getSqlFromBuilder(\Illuminate\Database\Query\Builder | Builder $builder): string
	{
		if ($builder instanceof Builder)
			$query = $builder->getQuery();
		else
			$query = $builder;

		$bindings = $query->getBindings();

		$bindings = array_map(function($item){
			if (is_string($item)) $item = '"'. $item .'"';
			return $item;
		}, $bindings);

		$sql = Str::replaceArray('?', $bindings, $query->toSql());
		return "$sql";
	}

    public static function getAutoDbName(): string
    {
        $autoDBConnectionName = config('autodb.autodb_connection');
        return config("database.connections.$autoDBConnectionName.database");
    }
	
	public static function getCarSlug(): string
	{
		return (Car::getIsUsed()) ? config('info.used_car_slug') : config('info.new_car_slug');
	}
}