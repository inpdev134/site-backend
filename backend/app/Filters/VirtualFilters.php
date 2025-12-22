<?php

namespace App\Filters;

use Advensys\Corecar\Models\VirtualView;

class VirtualFilters extends CarFilters
{
	protected ?string $modelClassName = VirtualView::class;
}