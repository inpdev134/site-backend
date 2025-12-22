<?php

namespace Advensys\Corecar\Events;

class ParseFeedEvent extends SiteEvents
{
	public const TYPES = [
		'start',
		'success',
		'error'
	];
}
