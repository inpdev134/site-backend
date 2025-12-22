<?php

use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Enums\Crm;
use Advensys\Orders\Enums\FormType;
use Advensys\Orders\Enums\OrderType;

return [
	'order_type_enum' => OrderType::class,
	'form_type_enum'  => FormType::class,
	'form_data_dto'   => FormDataDto::class,
];