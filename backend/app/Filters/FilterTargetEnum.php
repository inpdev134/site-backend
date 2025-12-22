<?php

namespace App\Filters;

use Advensys\Filters\Attributes\FilterTargetEnumInterface;

enum FilterTargetEnum: string implements FilterTargetEnumInterface
{
	public const DEFAULT = FilterTargetEnum::ALL;
	case NEW  = 'new';
	case USED = 'used';
	case ALL  = 'all';
	
	public function getValue(): string
	{
		return $this->value;
	}
}
