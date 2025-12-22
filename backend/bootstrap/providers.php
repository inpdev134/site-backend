<?php

use App\Providers\AppServiceProvider;
use AutoDB\ServiceProvider;

return [
	ServiceProvider::class,
	\Advensys\Filters\ServiceProvider::class,
	Advensys\Corecar\ServiceProvider::class,
	Advensys\Corecar\EventServiceProvider::class,
	Advensys\Orders\ServiceProvider::class,
	Orchestra\Parser\XmlServiceProvider::class,
	
	AppServiceProvider::class,
];
