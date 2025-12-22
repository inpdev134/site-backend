<?php

namespace Advensys\Orders\Enums;

use Advensys\Orders\CrmExportProviders\AcrmV1;
use Advensys\Orders\CrmExportProviders\AntonCRM;
use Advensys\Orders\CrmExportProviders\ArtemCrm;

enum Crm: string
{
	case ACRM_V1 = 'acrm:v1';
	case ACRM_V2 = 'acrm:v2';
	case PLEX    = 'plex';
	case ARTEM   = 'artem';
	case ANTON   = 'anton';
	
	public function providerClass(): string
	{
		return match ($this) {
			self::ARTEM => ArtemCrm::class,
			self::ANTON => AntonCRM::class,
			default     => AcrmV1::class
		};
	}
}
