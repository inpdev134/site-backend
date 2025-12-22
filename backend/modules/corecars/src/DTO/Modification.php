<?php

namespace Advensys\Corecar\DTO;

use Advensys\Dto\AbstractDTO;
use OpenApi\Attributes as OAT;


class Modification extends AbstractDTO
{
	public function __construct(

		public readonly int $id,

		public readonly string $model_version_key,

		public readonly string $key,

		public readonly array $techDetails,
	) {}
}