<?php

namespace App\Providers;

use App\Filters\CarTypeFilterResolver;
use App\Http\Controllers\Controller;
use App\Response\MetaHelper;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
	/**
	 * Register any application services.
	 *
	 * @return void
	 */
	public function register(): void
	{
		$this->app->resolving(Controller::class, function (Controller $controller) {
			if (app()->runningInConsole()) {
				return;
			}
			
			$route         = Route::current();
			$carPseudoType = $route?->parameter('car_type') ?? Request::get('car_type');

			$controller->setFilterHandler((new CarTypeFilterResolver())->resolve(
				is_string($carPseudoType) ? $carPseudoType : null,
				$route?->getName()
			));
			
			if ((bool)Request::get('detailed', false)) {
				$controller->setDetailed();
				$all = Request::all();
				unset($all['detailed']);
				Request::replace($all);
			}
		});
		
		$this->app->singleton(MetaHelper::class);
	}
	
	/**
	 * Bootstrap any application services.
	 *
	 * @return void
	 */
	public function boot(): void
	{
		$this->phoneFormat();
	}
	
	/**
	 * @return void
	 */
	private function phoneFormat(): void
	{
		$telCall = config('info.company.tel-call');
		
		config([
			'info.company.tel' => sprintf(
				"%s (%s) %s-%s-%s",
				substr($telCall, 0, 2),
				substr($telCall, 2, 3),
				substr($telCall, 5, 3),
				substr($telCall, 8, 2),
				substr($telCall, 10),
			)
		]);
	}
}
