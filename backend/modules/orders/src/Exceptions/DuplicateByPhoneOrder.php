<?php
declare(strict_types=1);


namespace Advensys\Orders\Exceptions;

use Monolog\Logger;


class DuplicateByPhoneOrder extends \Exception
{
	public function __construct()
	{
		parent::__construct('dublicate_24', \Monolog\Level::Error->value);
	}
}
