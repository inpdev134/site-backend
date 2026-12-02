<?php

namespace Advensys\Orders;

use Advensys\Orders\CrmExportProviders\AcrmV1;
use Advensys\Orders\CrmExportProviders\CrmProviderInterface;
use Advensys\Orders\Enums\Crm;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
	public function register(): void
	{
		$this->app->singleton(CrmProviderInterface::class, function() {
			$request          = app()->get(\Illuminate\Http\Request::class);
			/** @var Crm $crmProvider */
			$crmProvider      = config('orders.crm');
			$crmProviderClass = $crmProvider?->providerClass();
			
			if (is_null($crmProviderClass)) {
				$crmProviderClass = AcrmV1::class;
			}

			return new $crmProviderClass($request);
		});
	}
	
	public function boot(): void
	{
		// Миграции
		$this->migrations();
		
		// Конфиги
		$this->configs();
		
		//Роуты
		$this->routes();
	}
	
	private function migrations(): void
	{
		$this->publishes([
			__DIR__.'/../migrations/' => database_path('migrations')
		], 'orders-migrations');
		
		if ($this->app->runningInConsole()) {
			$this->loadMigrations();
		}
	}
	
	private function configs(): void
	{
		$configPath = __DIR__ . '/../config/orders.php';
		$this->mergeConfigFrom($configPath, 'orders');
		
		$this->publishes([
			$configPath => config_path('orders.php')
		], 'config');
	}
	
	private function routes(): void
	{
		$routesFile = __DIR__  . '/routes.php';
		if (File::isFile($routesFile)) {
			$this->loadRoutesFrom($routesFile);
		}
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