<?php

namespace Advensys\Orders\DTO;

use Advensys\Dto\AbstractDTO;
use Advensys\Dto\DTOInterface;

class TrackingDTO extends AbstractDTO implements DTOInterface
{
	public function __construct(
		protected ?string $gclid        = null,
		protected ?string $yclid        = null,
		protected ?string $fbclid       = null,
		protected ?string $rb_clickid   = null,
		protected ?string $ym_goal      = null,
		public ?UtmDTO $utm             = null,
	) {}
}