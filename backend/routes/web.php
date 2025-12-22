<?php
declare(strict_types=1);

use Advensys\Corecar\Controllers\ImportController;
use App\Http\Controllers\CarsController;
use App\Http\Controllers\InitController;
use App\Http\Controllers\ReviewsController;
use App\Response\Meta;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'backend'], function() {
	Route::post('/get-car-id', [CarsController::class, 'getCarIdFromFrontendLink'])
	     ->name("get-car-id");
	
	Route::post('/take-feed', [ImportController::class, 'index'])
	     ->name("take-feed");
	
	Route::post('/adv-feed', [ImportController::class, 'advFeed'])
	     ->name("adv-feed");
	
	Route::post('/cc', [ImportController::class, 'clearCache'])
	     ->name("clear-cache");
	
	Route::get('/init', [InitController::class, 'index'])
	     ->name("init");
	
	Route::get('/counters', [InitController::class, 'getCounters'])
	     ->name("counters");
	
	Route::get('/reviews', [ReviewsController::class, 'index'])
	     ->name('reviews');
	
	Route::get('/reviews/{car_id}', [ReviewsController::class, 'reviewsByCarId'])
	     ->name('reviews-by-car-id');
	
	Route::get('/meta', function() {
		return response()->json(['data' => Meta::get()]);
	});
	
	require __DIR__ . '/cars.php';
});



Route::fallback(function () {
	abort(404);
});
