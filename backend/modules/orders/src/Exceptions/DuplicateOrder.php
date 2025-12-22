<?php
declare(strict_types=1);


namespace Advensys\Orders\Exceptions;

use Monolog\Logger;


class DuplicateOrder extends \Exception
{
	public function __construct()
	{
		parent::__construct('Duplicate offer', \Monolog\Level::Error->value);
	}
}
