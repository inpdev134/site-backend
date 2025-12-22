<?php

namespace App\Providers;

use App\Filters\CarFilters;
use Advensys\Filters\FilterHandler;
use App\Filters\VirtualFilters;
use App\Http\Controllers\Controller;
use App\Response\MetaHelper;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Mockery\Exception;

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
			$carPseudoType = $route->parameter('car_type') ?? Request::get('car_type');
			
			if (is_null($carPseudoType)) {
				$controller->setFilterHandler(new FilterHandler(new CarFilters()));
				return;
			}
			
			if (str_contains($carPseudoType, '-cars')) {
				$carPseudoType = str_replace('-cars', '', $carPseudoType);
			}
			
			// TODO Времянка для теста
			$carPseudoType = ($carPseudoType === 'fresh') ? 'hot_offer' : $carPseudoType;
			
			$filter = ($carPseudoType === 'new' && $route->getName() !== 'car.car_page') ? new VirtualFilters(
			) : new CarFilters();
			
			// TODO в конфиг.
			$configSiteMode = 'hybrid';
			$filterHandler  = new FilterHandler($filter);
			
			if ($configSiteMode === 'hybrid') {
				match ($carPseudoType) {
					'fresh'     => $filterHandler->setFilter('fresh'),
					'used'      => $filterHandler->setFilter('not_virtual'),
					'new'       => $filterHandler->setFilter('virtual'),
					'hot_offer' => $filterHandler->setFilter('hot_offer'),
					'all'       => $filterHandler,
					default     => throw new Exception('Неверный псевдотип'),
				};
			}
			
			$controller->setFilterHandler($filterHandler);
			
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
