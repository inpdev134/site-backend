<?php

namespace Advensys\Corecar\Services;

use Advensys\Corecar\Events\ReviewsUpdateEvent;
use Advensys\Corecar\Exceptions\ExternalSystemFail;
use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Models\Review;
use App\Exceptions\Reporter;
use AutoDB\Models\Version;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReviewsService
{
	/**
	 * @throws GuzzleException
	 */
	public function update(): void
	{
		$httpClient = new Client();
		
		DB::beginTransaction();
		
		try {
			$url = rtrim((string) config('services.manager.url'), '/') . '/api/get-reviews';
			$res = $httpClient->post($url, [
				'form_params' => [
					'token'  => config('services.manager.token'),
					'domain' => config('info.domain'),
					'limit'  => 'no-limit',
				]
			]);
			
			$responseCode = $res->getStatusCode();
			
			if ($responseCode !== 200) {
				throw new ExternalSystemFail($url, $responseCode);
			}
			
			$content    = $res->getBody()->getContents();
			$reviewData = json_decode($content, true);
			
			DB::table('reviews')->where('source_id', '>', 0)->delete();
			
			foreach (array_chunk($reviewData, 10) as $reviewsChunk) {
				$reviewsChunk = array_map([$this, 'prepareReview'], $reviewsChunk);
				$reviewsChunk = array_filter($reviewsChunk, fn(array $item) => !empty($item));
				Review::insert($reviewsChunk);
			}
			
			DB::commit();
		} catch (Throwable $e) {
			DB::rollBack();
			Reporter::report($e, 'import');
			ReviewsUpdateEvent::dispatch('error', payload: $e);

			return;
		}
		
		ReviewsUpdateEvent::dispatch('success');
	}
	
	public function prepareReview(array $review): array
	{
		$review['source_id']    = $review['id'];
		$review['client_name']  = $review['name'];
		$review['created_at']   = Carbon::now()->toDateTimeString();
		$review['updated_at']   = Carbon::now()->toDateTimeString();
		$review['published_at'] = Carbon::parse($review['published_at'])->toDateString();
		$this->setCarId($review);
		
		try {
			$this->handleImages($review);
		} catch (Throwable $e) {
			return [];
		}
		
		return array_filter(
			$review,
			fn($item, $key) => in_array($key, Review::getFillables()), ARRAY_FILTER_USE_BOTH
		);
	}
	
	private function setCarId(array &$review): void
	{
		if (!empty($review['site_car_id']) && Car::find($review['site_car_id'])) {
			$review['car_id'] = $review['site_car_id'];
			return;
		}
		
		if ($checkCarBySourceId = Car::firstWhere('source_id', $review['car_id'])) {
			$review['car_id'] = $checkCarBySourceId->car_id;
			return;
		}
		
		if ($version = Version::find($review['version_id'])) {
			$car = Car::where([
				'model_version_key' => $version->model_version_key,
				'modification'      => $version->modification_key,
				'equipment_set'     => $version->equipment_set_key,
			])->first();
			
			if (!empty($car)) {
				$review['car_id'] = $car->car_id;
				return;
			}
		}
		
		// Если лендинг - то отзыв без car_id не отображается.
		if (config('app.is_landing')) {
			$review = [];
			return;
		}
		
		$review['car_id'] = null;
		unset($review['site_car_id']);
	}
	
	private function handleImages(array &$review): void
	{
		$imagesLocalPath = $this->uploadImageCopies($review, $this->getImagesContents($review));
		
		$review['image']         = $imagesLocalPath['image'];
		$review['image_preview'] = $imagesLocalPath['preview'];
	}
	
	private function getImagesContents(array $review): array
	{
		$imageContent        = file_get_contents($review['image']);
		$imagePreviewContent = file_get_contents($review['image_preview']);
		
		return [
			'image'   => $imageContent,
			'preview' => $imagePreviewContent
		];
	}
	
	private function uploadImageCopies(array $review, array $imagesContent): array
	{
		$rootReviewsImagesPath = "/var/www/sites/reviews/";
		
		$imagePath = $rootReviewsImagesPath . $review['id'] . '_image.' . pathinfo(
				$review['image'], PATHINFO_EXTENSION
			);
		
		if (!file_exists($imagePath)) {
			file_put_contents($imagePath, $imagesContent['image']);
		}
		
		$previewPath = $rootReviewsImagesPath . $review['id'] . '_preview.' . pathinfo(
				$review['image_preview'], PATHINFO_EXTENSION
			);
		
		if (!file_exists($previewPath)) {
			file_put_contents($previewPath, $imagesContent['preview']);
			
		}
		
		return [
			'image'   => $imagePath,
			'preview' => $previewPath
		];
	}
}
