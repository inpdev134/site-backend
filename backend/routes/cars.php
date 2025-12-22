<?php
declare(strict_types=1);

use App\Http\Controllers\CarsController;
use App\Http\Controllers\FilterController;
use Illuminate\Support\Facades\Route;

//Route::get('/fresh-cars/{id?}', [FilterController::class, 'getAllBrands'])
//     ->name("car.filter.all_brands");

Route::get('/count-fresh-by-car-id/{car_id}', [CarsController::class, 'countFreshByCarId'])
	->name("car.count-fresh-by-car-id");

Route::get('/related/{related_car_type}/{car_id}', [CarsController::class, 'relatedCars'])
	 ->name("car.related_cars");

Route::get('/new-cars/model-version/{model_version_key}', [CarsController::class, 'modelVersionForVirtual'])
     ->name("car.model_version");

Route::get('/filter', [FilterController::class, 'result'])
     ->name("car.filter");

Route::get('/brands', [FilterController::class, 'getAllBrands'])
     ->name("car.all_brands");

Route::get('/filter-option', [FilterController::class, 'list'])
     ->name("car.list-for-filter");

Route::get('/{car_type}/filter', [FilterController::class, 'result'])
     ->name("car.filter-route-param");

Route::get('/{car_type}/brands', [FilterController::class, 'getAllBrands'])
     ->name("car.all_brands-route-param");

Route::get('/{car_type}/filter-option', [FilterController::class, 'list'])
     ->name("car.list-for-filter-route-param");

Route::get('/{car_type}/car-page/{id}', [CarsController::class, 'index'])
     ->name("car.car_page");

