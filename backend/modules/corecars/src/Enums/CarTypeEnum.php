<?php

namespace Advensys\Corecar\Enums;

use OpenApi\Attributes as OA;


#[OA\Schema()]
enum CarTypeEnum: string
{
	case MOULAGE = 'moulage';
	case REAL    = 'real';
	case VIRTUAL = 'virtual';
}
