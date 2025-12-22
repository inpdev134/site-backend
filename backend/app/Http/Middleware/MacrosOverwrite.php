<?php

namespace App\Http\Middleware;

use Advensys\Corecar\Models\Meta;
use Carbon\Carbon;
use Closure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Advensys\Corecar\Services\CarsService;

class MacrosOverwrite
{
	/**
	 * Handle an incoming request.
	 *
	 * @param \Illuminate\Http\Request $request
	 * @param \Closure(\Illuminate\Http\Request): (Response|RedirectResponse) $next
	 * @return Response|RedirectResponse
	 *
	 * @throws NotFoundExceptionInterface
	 * @throws ContainerExceptionInterface
	 */
	public function handle(Request $request, Closure $next): Response|RedirectResponse|JsonResponse
	{
		if ($request->ajax()) {
			return $next($request);
		}
		
		$response = $next($request);
		
		if (isset($response->exception) || empty($response->original) || !is_array($response->original)) {
			return $response;
		}
		
		$payloadData = $response->original;
		if (empty($payloadData['data'])) {
			$payloadData = [];
		} else if ($payloadData['data'] instanceof Meta) {
			$payloadData = $payloadData['data']->toArray();
		} else if (!is_array($payloadData['data'])) {
			$payloadData = (array)$payloadData['data'];
		} else {
			$payloadData = (array)array_shift($payloadData['data']);
		}
		
		$content            = $response->getContent();
		$techDetails        = collect(Arr::has($payloadData, 'tech_details') ? $payloadData['tech_details'] : []);
		$modelName          = (Arr::has($payloadData, 'model')) ? $payloadData['model_name'] : '';
		$displayedModelName = Arr::get($payloadData, 'model_name_displayed');
		
		if (!is_null($displayedModelName)) {
			$modelName = $displayedModelName;
		}
		
		$content = strtr($content, [
			'{CITY}'           => config('info.company.city_pred'),
			'{CITY_ROD}'       => config('info.company.city_rod'),
			'{COMPANY_NAME}'   => config('info.company.name'),
			'{BRAND_NAME}'     => (Arr::has($payloadData, 'brand')) ? $payloadData['brand_name'] : '',
			'{BRAND_NAME_RU}'  => (Arr::has($payloadData, 'brand')) ? Arr::get($payloadData, 'brand_name_ru', $payloadData['brand_name']) : '',
			'{MODEL_NAME}'     => $modelName,
			'{MODEL_NAME_RU}'  => (Arr::has($payloadData, 'model')) ? Arr::get($payloadData, 'model_name_ru', $modelName) : $modelName,
			'{BODY}'           => (Arr::has($payloadData, 'body_name')) ? $payloadData['body_name'] : '',
			'{DOORS}'          => (Arr::has($payloadData, 'doors')) ? $payloadData['doors'] : '',
			'{PRICE}'          => (Arr::has($payloadData, 'price')) ? $payloadData['price'] : '',
			'{CREDIT_PERCENT}' => config('info.credit_rate'),
			'{GENERATION}'     => (Arr::has($payloadData, 'generation_name')) ? $payloadData['generation_name'] : '',
			'{MODIFICATION}'   => (Arr::has(
				$payloadData, 'modification_name'
			)) ? $payloadData['modification_name'] : '',
			'{EQ}'             => (Arr::has(
				$payloadData, 'equipment_set_name'
			)) ? $payloadData['equipment_set_name'] : '',
			'{CURRENT_YEAR}'   => Carbon::now()->year,
			'{YEAR}'           => (!empty($payloadData['year'])) ? $payloadData['year'] : '',
			'{CAR_YEAR}'       => (!empty($payloadData['year'])) ? $payloadData['year'] : '',
			'{RUN}'            => (!empty($payloadData['run'])) ? $payloadData['run'] . " км." : '',
			'{DISPLACEMENT}'   => Arr::get($techDetails->firstWhere('key', 'volume_litres'), 'value'),
			'{POWER}'          => Arr::get($techDetails->firstWhere('key', 'horse_power'), 'value'),
			'{TRANSMISSION}'   => Arr::get($techDetails->firstWhere('key', 'transmission'), 'value_key'),
			//		'{CURRENT_YEAR-5}' => Carbon::now()->subYears(5)->year,
		
		]);
		
		return $response->setContent($content);
	}
}
