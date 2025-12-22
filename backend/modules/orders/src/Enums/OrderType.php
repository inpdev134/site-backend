<?php

namespace Advensys\Orders\Enums;

use AutoDB\Enums\Options;
use OpenApi\Attributes as OAT;

#[OAT\Schema(schema: 'OrderType')]
enum OrderType: string implements OrderTypeInterface
{
	use Options;
	
	case CALLBACK    = 'callback';
	case CREDIT      = 'credit';
	case TRADE_IN    = 'trade_in';
	case INSTALLMENT = 'installment';
	case RESERVE     = 'reserve';
	case REPAYMENT   = 'repayment';
	
	public function label(): string
	{
		return match ($this) {
			self::CREDIT      => 'Кредит',
			self::TRADE_IN    => 'Трейд Ин',
			self::INSTALLMENT => 'Рассрочка',
			self::RESERVE     => 'Бронь',
			self::REPAYMENT   => 'Выкуп',
			self::CALLBACK    => 'Обратный звонок',
		};
	}
}