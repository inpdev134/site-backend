<?php

namespace Advensys\Corecar;

use Advensys\Corecar\ConsoleCommands\Parse;
use Advensys\Corecar\ConsoleCommands\SiteInit;
use Advensys\Corecar\Services\CarsService;
use Advensys\Corecar\Services\ImageService;
use Advensys\Corecar\Services\Import\AutoResourcesServiceProvider;
use Advensys\Corecar\Services\ConsoleOutputService;
use Advensys\Corecar\ConsoleCommands\ParseForcedUpdate;
use Advensys\Corecar\Services\Import\ImportService;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
	public function register(): void
	{
		if (app()->runningInConsole()) {
			$this->app->register(AutoResourcesServiceProvider::class);
			$this->app->singleton(ImportService::class);
			$this->app->singleton(ConsoleOutputService::class);
		}
		$this->app->singleton(CarsService::class);
		$this->app->singleton(ImageService::class);
	}
	
	public function boot(Router $router): void
	{
		// Миграции
		$this->publishes([
			__DIR__.'/../migrations/' => database_path('migrations')
		], 'corecar-migrations');
		
		if ($this->app->runningInConsole()) {
			$this->loadMigrations();
			$this->commands([
				Parse::class,
				ParseForcedUpdate::class,
				SiteInit::class,
			]);
		}
		
		// Конфиги
		$this->mergeConfigFrom(__DIR__ . '/../config/eq_modif_groups.php', 'eq_modif_groups');
		$this->mergeConfigFrom(__DIR__ . '/../config/eq_default.php', 'eq_default');

	}
	
	private function loadMigrations(): void
	{
		$mainPath = realpath(__DIR__ . '/../migrations');
		if (!$mainPath) {
			return;
		}
		$directories = glob($mainPath . '/*', GLOB_ONLYDIR);
		$paths = array_merge([$mainPath], $directories);
		$this->loadMigrationsFrom($paths);
	}
}