<?php

use Advensys\Orders\CrmExportProviders\AcrmV1;
use Advensys\Orders\CrmExportProviders\CrmProviderInterface;
use Advensys\Orders\Http\Controllers\CrmController;
use Advensys\Orders\Http\Controllers\OrderController;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::group(['prefix' => 'backend'], function () {
	Route::post('/send/order', OrderController::class)
		 ->withoutMiddleware(EncryptCookies::class)
	     ->name('web.order');
	
	$crmProvider = config('orders.crm');
	/** @var CrmProviderInterface $crmProviderClass */
	$crmProviderClass = $crmProvider?->providerClass();
	
	if (is_null($crmProviderClass)) {
		$crmProviderClass = AcrmV1::class;
	}
	
	$method = $crmProviderClass::METHOD;
	
	Route::$method('export/crm', [CrmController::class, 'export'])
	     ->name('crm');

//	Route::any('export/crm', function (Request $request) {
//		if (!($request->isMethod('GET') || $request->isMethod('POST'))) {
//			abort(403);
//		}
//
//		/** @var CrmProviderInterface $provider */
//		$provider = app()->get(CrmProviderInterface::class);
//		return (new CrmController())->export($provider);
//	});
//
//	Route::get('export/crm', [CrmController::class, 'export'])
//	     ->name('crm');
});