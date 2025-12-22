<?php

namespace Advensys\Corecar\Models;

use Advensys\Corecar\Interfaces\Filters\ListCarsFilterInterface;

use Advensys\Filters\FilterEloquentBuilder;
use Advensys\Filters\FilterHandler;
use Illuminate\Database\Eloquent\Builder;

/**
 * @method static applyFilter(FilterHandler $filterHandler)
 */
class FilterListData extends SiteModel
{
	use ViewTrait;
	
	protected $table = 'filter_list';
	
	public function scopeApplyFilter(Builder $builder, FilterHandler $filterHandler): FilterEloquentBuilder
	{
		return $filterHandler->apply($builder)->getBuilder();
	}
	
}