<?php

Route::get('/sitemap.xml', function() {
	
	// create new sitemap object
	$sitemap = App::make('sitemap');
	
	// set cache key (string), duration in minutes (Carbon|Datetime|int), turn on/off (boolean)
	// by default cache is disabled
	$sitemap->setCache('laravel.sitemap', 86400);
	
	// check if there is cached sitemap and build new only if is not
	if (!$sitemap->isCached()) {
		// add item to the sitemap (url, date, priority, freq)
		$sitemap->add(config('app.url'), Carbon::now(), '1.0', 'daily');
		$sitemap->add(URL::to('/auto/'), Carbon::now(), '0.9', 'daily');
		
		$sitemap->add(URL::to('/reviews/'), Carbon::now(), '0.7', 'daily');
		$sitemap->add(URL::to('/contacts/'), Carbon::now(), '0.7', 'daily');
		$sitemap->add(URL::to('/credit/'), Carbon::now(), '0.7', 'daily');
		$sitemap->add(URL::to('/installment/'), Carbon::now(), '0.7', 'daily');
		$sitemap->add(URL::to('/tradeIn/'), Carbon::now(), '0.7', 'daily');
		$sitemap->add(URL::to('/buyout/'), Carbon::now(), '0.7', 'daily');
		
		$brands = Brand::withCount('cars')->with(['models'])->get();
		$brands = $brands->filter(function($brand) { return $brand->cars_count > 0; });
		foreach ($brands as $brand)
		{
			$sitemap->add(URL::to('/auto/') . $brand->slug . '/', $brand->cars()->first()->updated_at, '0.9', 'daily');
			foreach ($brand->models as $model)
				$sitemap->add(
					config('app.url') . route('web.model', ['brand_slug' => $brand->slug, 'model_slug' => $model->slug]), $brand->cars()->first()->updated_at, '0.9', 'daily');
		}
		
		// get all cars from db
		$cars = Car::orderBy('updated_at', 'desc')->with('images')->get();
		// add every car to the sitemap
		foreach ($cars as $car) {
//			$images = array();
//			foreach ($car->images as $image) {
//				$images[] = array(
//					'url' => config('app.url') . '/' . $image->path,
//					'title' => $image->title,
//					'caption' => $image->description
//				);
//			}
			$sitemap->add(config('app.url') . CarsHelper::getCarLink($car), $car->updated_at, '0.9', 'daily');
		}
	}
	
	// show your sitemap (options: 'xml' (default), 'html', 'txt', 'ror-rss', 'ror-rdf')
	return $sitemap->render('xml');
});