<?php

namespace Advensys\Corecar\Exceptions;

use Exception;
use Monolog\Level;

class ExternalSystemFail extends Exception
{
	public function __construct(string $url, int $responseCode)
	{
		parent::__construct("Код ответа внешней системы $responseCode, url: $url", Level::Error->value);
	}
}