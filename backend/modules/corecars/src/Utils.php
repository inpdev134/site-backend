<?php

namespace Advensys\Corecar;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Utils
{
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
}