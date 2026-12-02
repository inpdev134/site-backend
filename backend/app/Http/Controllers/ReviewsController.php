<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Models\Review;
use App\Response\Meta;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Throwable;

class ReviewsController extends Controller
{
	/**
	 * @throws Throwable
	 */
	public function index(): JsonResponse
	{
		$skip   = (int)$this->request->get('skip', 0);
		$limit  = (int)$this->request->get('limit', 8);
		$offset = $limit * $skip;
		
		$reviews = Review::orderBy('published_at', 'desc')
		                 ->limit($limit)
		                 ->offset($offset)
		                 ->get()
		                 ->toArray();
		
		$countAll = Review::count();
		$meta     = Meta::get();
		$data     = array_values($this->prepareResponse($reviews));
		
		return response()->json(
			compact(['data', 'countAll', 'skip', 'limit', 'meta']),
			options: JSON_UNESCAPED_SLASHES | JSON_OBJECT_AS_ARRAY
		);
	}
	
	/**
	 * @throws Exception
	 */
	public function reviewsByCarId(string $carId): JsonResponse
	{
		$skip   = (int)$this->request->get('skip', 0);
		$limit  = (int)$this->request->get('limit', 8);
		$offset = $limit * $skip;
		
		$car    = Car::find($carId);
		
		if (empty($car)) {
			return response()->json(['error' => "Не найдена тачка по car_id = $carId"], status: 404);
		}
 	
		$carIds = [$carId];
		
		if ($car->type === CarTypeEnum::VIRTUAL->value) {
			$carIds = Car::where([
				'type'              => CarTypeEnum::VIRTUAL->value,
				'model_version_key' => $car->model_version_key
			])->pluck('car_id')->toArray();
		}
		
		$reviews = Review::orderBy('published_at', 'desc')
		                 ->whereIn('car_id', $carIds)
		                 ->limit($limit)
		                 ->offset($offset)
		                 ->get()
		                 ->toArray();
		
		$countAll = Review::where('car_id', $carId)->count();
		$data     = array_values($this->prepareResponse($reviews));
		
		return response()->json(
			compact(['data', 'countAll', 'skip', 'limit']),
			options: JSON_UNESCAPED_SLASHES | JSON_OBJECT_AS_ARRAY
		);
	}
	
	private function prepareResponse(array $reviews)
	{
		if (empty($reviews)) {
			return [];
		}
		
		$protocol = (!empty($_SERVER['HTTPS'])) ? 'https://' : 'http://';
		$domain   = $protocol . $_SERVER['HTTP_HOST'];
		
		return array_map(function (array $review) use ($domain) {
			$imageFilename           = pathinfo($review['image'], PATHINFO_FILENAME);
			$imageExtension          = pathinfo($review['image'], PATHINFO_EXTENSION);
			$previewFilename         = pathinfo($review['image_preview'], PATHINFO_FILENAME);
			$previewExtension        = pathinfo($review['image_preview'], PATHINFO_EXTENSION);
			$review['image']         = $domain . "/reviews/$imageFilename.$imageExtension";
			$review['image_preview'] = $domain . "/reviews/$previewFilename.$previewExtension";
			$review['car_link']      = null;
			$review['id']            = $review['source_id'];
			$review['name']          = $review['client_name'];
			
			unset($review['source_id'], $review['client_name']);
			
			$review['published_at'] = Carbon::parse($review['published_at'])->timestamp;
			
			if (!empty($review['car_id'])) {
				$car = Car::find($review['car_id']);
				try {
					$review['car_link'] = parse_url($car->getFrontendLink(), PHP_URL_PATH);
				} catch (Throwable $e) {
					//
				}
			}
			
			return $review;
		}, $reviews);
	}
}
