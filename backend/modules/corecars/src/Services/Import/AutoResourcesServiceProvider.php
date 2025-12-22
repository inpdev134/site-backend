<?php
declare(strict_types=1);

namespace Advensys\Corecar\Services\Import;

use Advensys\Corecar\DTO\CarVersionImportDTO;
use Advensys\Corecar\DTO\ClosureValues;
use Advensys\Corecar\DTO\DTOInterface;
use Advensys\Corecar\Services\Import\AutoResources\AFeeds;
use Advensys\Corecar\Services\Import\AutoResources\NewCars;
use Illuminate\Support\ServiceProvider;

class AutoResourcesServiceProvider extends ServiceProvider
{
	protected bool $defer = true;

    /**
     * Register services.
     *
     * @return void
     */
    public function register(): void
    {
	    /**
	     * Register Autoresources
	     */
    	$this->app->bind(AFeeds::SLUG, AFeeds::class);
    	$this->app->bind(NewCars::SLUG, NewCars::class);

	    /**
	     * Register DTO's
	     */
    	$this->app->bind(CarVersionImportDTO::class);


    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

	public function provides(): array
	{
		return [
			'Advensys\Corecar\Services\Import\AbstractResource',
			'Advensys\Corecar\ClosureValues'
		];
	}
}
