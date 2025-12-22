<?php

namespace App\Traits;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

trait SetFilterTrait
{
	/**
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 */
	private function loopSetFilter(array $data, ?string $_name = null): void
	{
		foreach ($data as $name => $param) {
			if (is_array($param)) {
				$this->loopSetFilter($param, $name);
				continue;
			}
			$name = ($_name) ?? $name;
			$this->setFilter($name, $param);
		}
	}
}