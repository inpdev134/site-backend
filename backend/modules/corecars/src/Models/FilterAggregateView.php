<?php

namespace Advensys\Corecar\Models;

use Advensys\Filters\FilterEloquentBuilder;
use Advensys\Filters\FilterHandler;
use Illuminate\Database\Eloquent\Builder;

/**
 * @method static applyFilter(FilterHandler $filterHandler)
 */
class FilterAggregateView extends SiteModel
{
	use ViewTrait;
	
	protected $table = 'filter_aggregate';
	
	public function scopeApplyFilter(Builder $builder, FilterHandler $filterHandler): FilterEloquentBuilder
	{
		return $filterHandler->apply()->getBuilder();
	}
}