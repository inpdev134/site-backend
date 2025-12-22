<?php

namespace Advensys\Corecar\Models;

use Advensys\Corecar\Enums\Availability;
use Advensys\Filters\FilterEloquentBuilder;
use Advensys\Filters\FilterHandler;
use AutoDB\Enums\ColorsEnum;
use AutoDB\Enums\EngineTypeEnum;
use Illuminate\Database\Eloquent\Builder;

class VirtualView extends Car
{
	use ViewTrait;
	
	protected $table = Car::VIRTUAL_VIEW_NAME;
//	protected $casts = [
//		'availability'       => Availability::class,
//		'color'              => ColorsEnum::class,
//		'images'             => 'array',
//		'colors'             => 'array',
//		'source_update_date' => 'immutable_datetime',
//		'years_array'        => 'array',
//		'equipment_items'    => 'array',
//	];
}