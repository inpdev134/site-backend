<?php

use App\Http\Controllers\ReviewsController;

Route::get('/reviews/', [ReviewsController::class, 'all'])
     ->name('web.reviews');

Route::get('/review/{review}/', [ReviewsController::class, 'one'])
     ->name('web.review');