<?php

namespace Advensys\Corecar\Events;

class ReviewsUpdateEvent extends SiteEvents
{
	public const TYPES = [
		'success',
		'error',
	];
}