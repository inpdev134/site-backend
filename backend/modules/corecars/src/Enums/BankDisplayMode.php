<?php

namespace Advensys\Corecar\Enums;

enum BankDisplayMode: int
{
	case NAME_LOGO              = 1;
	case NAME_LOGO_LICENSE      = 2;
	case NAME_LOGO_LICENSE_LINK = 3;
	
	public function additionalElements(array $bank): string
	{
		return match ($this) {
			self::NAME_LOGO              => '',
			self::NAME_LOGO_LICENSE      => "<div>{$bank['license_text']}</div>",
			self::NAME_LOGO_LICENSE_LINK => "<a href='/images/licenses/{$bank['license_file']}'>{$bank['license_text']}</a>",
		};
	}
}