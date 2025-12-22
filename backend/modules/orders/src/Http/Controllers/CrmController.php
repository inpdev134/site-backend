<?php
declare(strict_types=1);

namespace Advensys\Orders\Http\Controllers;


use Advensys\Orders\CrmExportProviders\CrmProviderInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;


class CrmController extends BaseController
{
	public function export(CrmProviderInterface $provider): JsonResponse
	{
		return response()->json($provider->getExportData());
	}
}
