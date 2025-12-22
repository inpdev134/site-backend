<?php
declare(strict_types=1);

namespace Advensys\Corecar\Models;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Filters\FilterEloquentBuilder;
use Advensys\Filters\FilterHandler;
use Advensys\Corecar\Enums\Availability;
use App\Exceptions\Reporter;
use AutoDB\Enums\ColorsEnum;
use DateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * @method static FilterEloquentBuilder applyFilter(FilterHandler $filterHandler)
 *
 * @property string $car_id
 * @property string $type
 * @property bool $hot_offer
 * @property string $brand
 * @property string $brand_name
 * @property string $brand_name_ru
 * @property string $model
 * @property string $model_name
 * @property string $model_name_ru
 * @property string $model_name_displayed
 * @property string $model_version_key
 * @property string $modification_key
 * @property string $modification_name
 * @property string $generation
 * @property string $generation_name
 * @property string $equipment_set_key
 * @property string $body
 * @property string $edition
 * @property int $doors
 * @property Availability $availability
 * @property int $price
 * @property int $base_price
 * @property DateTime $source_update_date
 * @property array $colors
 * @property array $gallery
 * @property string $vin
 * @property int $year
 * @property ColorsEnum $color
 * @property int $owners
 * @property int $run
 * @property array $images
 * @property int $horse_power
 * @property float $volume_litres
 * @property string $drive
 * @property string $transmission
 * @property ?int   $adv_marginality
 *
 * @mixin Builder
 */
class Car extends SiteModel implements CheckUpdatedInterface
{
	public const TABLE_NAME        = 'cars';
	public const VIRTUAL_VIEW_NAME = 'virtual_view';
	
	protected $table = self::TABLE_NAME;
	
	protected $primaryKey = 'car_id';
	protected $keyType    = 'string';
	protected $guarded    = [];
	
	protected $casts = [
		'availability'       => Availability::class,
		'color'              => ColorsEnum::class,
		'images'             => 'array',
		'colors'             => 'array',
		'gallery'            => 'array',
		'source_update_date' => 'immutable_datetime',
		'years_array'        => 'array',
		'equipment_items'    => 'array',
		'year'               => 'int',
		'doors'              => 'int',
		'hot_offer'          => 'bool',
	];
	
	protected $hidden = [
		'source_update_date',
	];
	
	
	private static bool $emptyTable = false;
	
	/**
	 * Временное решение по определению ссылки на фронтенде для фидов и црм
	 *
	 * @param bool $virtualLinkToMvk <b>Флаг переопределения ссылки виртуальных с конкретной тачки
	 * на разводящую по model_version_key </b>
	 * @return string
	 * @throws Throwable
	 */
	public function getFrontendLink(bool $virtualLinkToMvk = true): string
	{
		$domain = config('info.domain');
		try {
			$edition = !empty($this->edition) ? '-' . Str::slug(strtolower($this->edition), '-') : '';
			
			if (config('app.is_landing')) {
				return $this->landingLink($domain, $edition);
			}
			
			if ($this->type === CarTypeEnum::VIRTUAL->value) {
				return ($virtualLinkToMvk)
						? "https://$domain/cars-new/{$this->brand}/{$this->model}/{$this->generation}-{$this->body}{$edition}-{$this->doors}/version/$this->car_id"
						: "https://$domain/cars-new/{$this->brand}/{$this->model}/{$this->generation}-{$this->body}{$edition}-{$this->doors}/";
			}
			
			config('info.fresh_run');
			config('info.fresh_year');
			
			if ($this->type !== CarTypeEnum::VIRTUAL->value
				&& $this->run < config('info.fresh_run')
				&& $this->year >= config('info.fresh_year')
			) {
				return "https://$domain/cars-new/{$this->brand}/{$this->model}/{$this->generation}-{$this->body}{$edition}-{$this->doors}/{$this->car_id}/";
			}
			
			return "https://$domain/cars-used/{$this->brand}/{$this->model}/{$this->car_id}/";
		}
		catch (Throwable $exception) {
			if (!app()->isProduction()) {
				throw $exception;
			}
			
			Reporter::report($exception, channels: ['critical', 'site']);
			return "https://$domain";
		}
	}
	
	public static function fillWithCast(array $items): Model|Car
	{
		$instance = self::newModelInstance();
		$casted   = [];
		
		foreach ($instance->casts as $key => $value) {
			if (array_key_exists($key, $items)) {
				$casted[$key] = $instance->castAttribute($key, $items[$key]);
			}
		}
		
		return $instance->forceFill(array_merge($items, $casted));
	}
	
	public static function isEmptyTable(): bool
	{
		return self::$emptyTable;
	}
	
	public static function checkEmptyTable(): void
	{
		$count = DB::table('cars')
		           ->count();
		
		if ($count === 0) {
			self::$emptyTable = true;
		}
		
	}
	
	public static function getFillables(): array
	{
		return (new self())->fillable;
	}
	
	public static function checkUpdated(string $sourceId, string $sourceName, string $sourceUpdatedValue
	): bool {
		/** @var Car|null $checkUpdateCar */
		$checkUpdateCar = DB::table('cars')
		                    ->select('car_id')
		                    ->where('source_id', $sourceId)
		                    ->where('source_name', $sourceName)
		                    ->where('source_update_date', '>=', $sourceUpdatedValue)
		                    ->first();
		
		
		return is_null($checkUpdateCar);
	}
	
	public function scopeApplyFilter(Builder $builder, FilterHandler $filterHandler): FilterEloquentBuilder
	{
		return $filterHandler->apply()->getBuilder();
	}
	
	private function landingLink(string $domain, string $edition): string
	{
		return ($this->type === CarTypeEnum::VIRTUAL->value)
			? "https://$domain/display-cars/{$this->model}-{$this->generation}-{$this->body}{$edition}-{$this->doors}/"
			: "https://$domain/display-cars/{$this->model}-{$this->generation}-{$this->body}{$edition}-{$this->doors}/new-car/$this->car_id/";
	}
}
