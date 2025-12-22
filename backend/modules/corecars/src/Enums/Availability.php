<?php

namespace Advensys\Corecar\Enums;

use AutoDB\Enums\Options;

enum Availability: string
{
	use Options;
	
	case SALON      = 'salon';
	case SKLAD      = 'sklad';
	case ON_REQUEST = 'on_request';
	case UNKNOWN    = 'unknown';
	
	public function label(): string
	{
		return match ($this) {
			self::SALON      => 'В салоне',
			self::SKLAD      => 'На складе',
			self::ON_REQUEST => 'Под заказ',
			self::UNKNOWN    => 'Неизвестно',
		};
	}
}
