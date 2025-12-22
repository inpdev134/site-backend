<?php

use App\Http\Controllers\FavoriteController;

Route::get('/favorites', [FavoriteController::class, 'index'])
	 ->name('web.favorites');

Route::get('/favorites/count', [FavoriteController::class, 'favoritesCount'])
//			 ->middleware('xhr')
	 ->name('web.favorites.count');

Route::get('/favorites/toggle/{car_id}', [FavoriteController::class, 'toggleFavorites'])
//			 ->middleware('xhr')
     ->name('web.favorites.toggle');