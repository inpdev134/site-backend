<?php

namespace Advensys\Corecar\Services\Import;

use Advensys\Corecar\DTO\CarVersionImportDTO;
use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Events\UpdateCarsEvents;
use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Services\Import\AutoResources\AbstractResource;
use Advensys\Corecar\Services\ReviewsService;
use App\Exceptions\Reporter;
use AutoDB\Models\Gallery;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use PDO;
use SmartStorage\CommandsEnum;
use SmartStorage\ImageSizesEnum;
use SmartStorage\SmartStorageClient;
use Throwable;
use SmartStorage\SmartStorageObjectIdTypeFlag as StorageFlag;

final readonly class ImportService
{
	private array $watermarkDomains;
	
	public function __construct() {
		$this->watermarkDomains = config('watermark');
	}
	
	/**
	 * @param AbstractResource $resource
	 */
	public function deleteCars(AbstractResource $resource): void
	{
		// TODO проверка доступности autodb + дамп базы и при критической ошибке заливаем обратно
		
		$allCarsInDb    = Car::where('source_name', $resource->getSlug())->pluck('source_id')->toArray();
		$carIdsToDelete = array_diff($allCarsInDb, $resource->getSourcesIDs());
		Car::where([
			'source_name' => $resource->getSlug(),
		])->whereIn('source_id', $carIdsToDelete)
		   ->delete();
		
		$eventPayload = [
			'message' => 'Удалены авто из сайта',
			'data'    => array_values($carIdsToDelete),
		];
		
		UpdateCarsEvents::dispatch('delete', $eventPayload);
	}
	
	/**
	 * @param CarVersionImportDTO[] $data
	 * @param AbstractResource $resource
	 * @throws Throwable
	 */
	public function saveCarsData(array $data, AbstractResource $resource): void
	{
		UpdateCarsEvents::dispatch('start', count($data));
		
		$autoDBConnectionName = config('autodb.autodb_connection');
		$versionsTemplateSql  = file_get_contents(base_path('/backend/modules/corecars/queries/version_data.sql'));
		$carsTableColumns     = $this->getCarsTableColumns();
		
		foreach ($data as $parsedCar) {
			try {
				$carData     = $parsedCar->toArray();
				$versionsSql = sprintf(
					$versionsTemplateSql,
					$parsedCar->model_version_key,
					$parsedCar->modification_key,
					$parsedCar->equipment_set_key,
				);
				
				$versionData = DB::connection($autoDBConnectionName)
				                 ->selectOne($versionsSql);
				
				if (empty($versionData)) {
					throw new Exception('version data not found');
				}
				
				$colorsQuery = "SELECT JSON_ARRAYAGG(JSON_OBJECT('model_version_key', col.model_version_key, 'key', col.`key`, 'name', col.name, 'rgb', col.rgb, 'autoru_key', col.autoru_key)) as colors
								           FROM autodb.colors col
								           WHERE col.model_version_key = '$parsedCar->model_version_key'";
				
				$gallery = Gallery::where('model_version_key', $parsedCar->model_version_key)->get();
				
				$colors = DB::connection($autoDBConnectionName)
				            ->selectOne($colorsQuery);
				
				
				$carData = array_merge($carData, (array)$versionData);
				
				$carData['images']               = $this->prepareImages($parsedCar->images, $carData);
				$carData['colors']               = $this->prepareColors(json_decode($colors->colors, true));
				$carData['gallery']              = $this->prepareGallery(($gallery->isNotEmpty()) ? $gallery : null);
				$carData['model_name_displayed'] = !empty($carData['site_model_name']) ? $carData['site_model_name'] : null;
				
				
				unset($carData['source_id']);
				
				Car::updateOrCreate([
					'source_name' => $resource->getSlug(),
					'source_id'   => $parsedCar->source_id,
				], array_intersect_key($carData, array_flip($carsTableColumns)));
				
				UpdateCarsEvents::dispatch('updated');
			} catch (Throwable $e) {
				UpdateCarsEvents::dispatch('error', $e);
				Reporter::report($e, 'import');
				continue;
			}
		}
		
		if (count($data) > 0) {
			UpdateCarsEvents::dispatch('aggregate_eq');
			DB::statement('CALL fill_aggregate_equipment_set()');
		}
		
		DB::statement('CALL fill_virtual_view()');
		
		$countCars = [];
		
		foreach (CarTypeEnum::cases() as $type) {
			$countCars[$type->value] = Car::where('type', $type->value)->count();
		}
		
		$this->updateReviews();
		
		UpdateCarsEvents::dispatch('success', $countCars);
	}
	
	/**
	 * @throws GuzzleException
	 */
	private function updateReviews(): void
	{
		$reviewsService = new ReviewsService();
		
		$reviewsService->update();
	}
	
	/**
	 * @throws Exception
	 */
	private function prepareImages(?array $images, array $carData): array
	{
		if (is_null($images) || $carData['type'] === CarTypeEnum::VIRTUAL) {
			return [];
		}
		
		foreach ($images as $key => $uuidWithExt) {
			$domain       = config('info.domain');
			$images[$key] = [];
			
			$extension = preg_replace('/.*\./', '', $uuidWithExt);
			$uuid      = preg_replace("/\.\w+$/", '', $uuidWithExt);
			$uuid      = rtrim($uuid, '.');
//			dump($extension);
//			dd($uuid);
			
			$type = match ($carData['type']) {
				CarTypeEnum::REAL    => StorageFlag::CAR | StorageFlag::REAL,
				CarTypeEnum::MOULAGE => StorageFlag::CAR | StorageFlag::MOULAGE,
				default              => throw new Exception('Неверный тип авто'),
			};
			
			$objectId = SmartStorageClient::getObjectId($uuid, $type);
			
			foreach (ImageSizesEnum::cases() as $size) {
				$commandValue =  $size->command()->value;
				
				if (in_array($domain, $this->watermarkDomains)) {
					$commandValue = $commandValue | CommandsEnum::WATERMARK->value;
				}
				
				$crypt = SmartStorageClient::query($domain, $commandValue, $objectId)->url();
				
				$images[$key][$size->value] = "https://scdn.adsys.me/$domain/$crypt.$extension";
			}
			
			
		}
		
		
		return $images;
	}
	
	/**
	 * @throws Exception
	 */
	private function prepareGallery(?Collection $gallery): array
	{
		if (is_null($gallery)) {
			return [];
		}
		
		$images = [];
		
		foreach ($gallery as $galleryImage) {
			$domain                       = config('info.domain');
			$images[$galleryImage->order] = [];
			
			$extension = $galleryImage->extension;
			$uuid      = $galleryImage->uuid;
			
			
			$objectId = SmartStorageClient::getObjectId(
				$uuid, StorageFlag::CAR | StorageFlag::GALLERY
			);
			
			foreach (ImageSizesEnum::cases() as $size) {
				$crypt = SmartStorageClient::query($domain, $size->command()->value, $objectId)->url();
				
				$images[$galleryImage->order][$size->value] = "https://scdn.adsys.me/$domain/$crypt.$extension";
			}
		}
		
		
		return $images;
	}
	
	private function prepareColors(?array $colors): array
	{
		if (is_null($colors)) {
			return [];
		}
		
		$domain = config('info.domain');
		
		foreach ($colors as $key => &$color) {
			$id = $color['model_version_key'] . '-' . $color['key'];
			
			$objectId = SmartStorageClient::getObjectId(
				$id, StorageFlag::CAR | StorageFlag::COLOR | StorageFlag::NEW
			);
			
			$color['url'] = [];

			$color['url']['for_banner'] = $this->forBannerColors($domain, $objectId);
			
			foreach (ImageSizesEnum::cases() as $size) {
				
				$commandValue =  $size->command()->value;
				
				if (in_array($domain, $this->watermarkDomains)) {
					$commandValue = $commandValue | CommandsEnum::WATERMARK->value;
				}
				
				$crypt = SmartStorageClient::query($domain, $commandValue, $objectId)->url();
				
				$color['url'][$size->value] = "https://scdn.adsys.me/$domain/$crypt.png";
			}
		}
		
		return $colors;
	}
	
	private function forBannerColors(string $domain, int $objectId): string
	{
		$commandValue = ImageSizesEnum::FULL->command()->value;
		$crypt        = SmartStorageClient::query($domain, $commandValue, $objectId)->url();
		
		return "https://scdn.adsys.me/$domain/$crypt.png";
	}
	
	/**
	 * <b>Все столбцы таблицы cars в базе данных</b>
	 * <br>
	 * <i>Нужно для корректной работы механизма импорта при обновлениях (миграциях в бд) бекенда</i>
	 *
	 * @return array
	 */
	private function getCarsTableColumns(): array
	{
		$query   = "SHOW COLUMNS FROM cars;";
		$pdo     = DB::getPdo();
		$stmt    = $pdo->query($query);
		$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
		
		return array_column($columns, 'Field');
	}
}
