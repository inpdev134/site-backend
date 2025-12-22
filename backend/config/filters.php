<?php

use App\Filters\CarFilters;

return [
	'registered_filters' => [
		CarFilters::class,
		\App\Filters\VirtualFilters::class
	],
];