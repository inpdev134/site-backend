<?php

namespace App\Providers;

use App\Exceptions\Reporter;
use App\ManagerConfigs\Config;
use Illuminate\Support\ServiceProvider;

class ConfigManagerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
	    try {
		    (new Config())->setToConfig();
	    }
	    catch (\Throwable $exception) {
		    Reporter::report($exception, 'critical');
	    }
    }
}
