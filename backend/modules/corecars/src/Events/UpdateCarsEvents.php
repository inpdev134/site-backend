<?php

namespace Advensys\Corecar\Events;

class UpdateCarsEvents extends SiteEvents
{
	public const TYPES = [
		'start',
		'success',
		'error',
		'updated',
		'delete',
		'aggregate_eq'
	];
}
