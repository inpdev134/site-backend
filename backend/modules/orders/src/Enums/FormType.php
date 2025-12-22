<?php

namespace Advensys\Orders\Enums;

use AutoDB\Enums\Options;
use OpenApi\Attributes as OAT;

#[OAT\Schema(schema: 'FormType')]
enum FormType: string
{
	// TODO Подумать какие могут быть типы форм
	use Options;
	case INNER_PAGE = 'inner_page';
	case POPUP      = 'popup';
}
