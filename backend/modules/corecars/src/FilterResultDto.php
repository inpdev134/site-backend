<?php

namespace Advensys\Corecar;

use Advensys\Corecar\DTO\CarItem;

readonly class FilterResultDto
{
	/**
	 * @param array<array-key, CarItem> $carItems
	 * @param int $countAll
	 */
	public function __construct(
		public array $carItems,
		public int $countAll,
		public int $skip,
		public int $limit,
	) {}
}