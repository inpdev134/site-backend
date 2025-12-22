<?php
declare(strict_types=1);

namespace App\Filters;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Filters\Attributes\Filter;
use Advensys\Corecar\Models\Car;
use AutoDB\Enums\EngineTypeEnum;
use AutoDB\Enums\TransmissionEnum;
use Advensys\Filters\FilterEloquentBuilder as Builder;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @psalm-suppress MissingConstructor
 */
class CarFilters extends \Advensys\Filters\Filter
{
	/**
	 * @var class-string<Model>
	 */
	protected ?string $modelClassName = Car::class;
	
	#[Filter('id', 'ID машин', target: FilterTargetEnum::ALL)]
	public function id(string $id): Builder
	{	
		return $this->builder->where( 'car_id','=', $id);
	}

	#[Filter('brand', 'Бренд')]
	public function brand(string $brandSlug): Builder
	{
		return $this->builder->where("brand", '=', $brandSlug);
	}

	#[Filter('model', 'Модель')]
	public function model(string $modelSlug): Builder
	{
		return $this->builder->where("model", '=', $modelSlug);
	}

    #[Filter('generation', 'Поколение')]
    public function generation(string $generationSlug): Builder
    {
        return $this->builder->where("generation", '=', $generationSlug);
    }

	#[Filter('model_version_key', 'Модель-версии')]
	public function modelVersionKey(string $modelVersionKey): Builder
	{
		return $this->builder->where("model_version_key", '=', $modelVersionKey);
	}
	
	#[Filter('body', 'Кузов')]
	public function body(string $body): Builder
	{
		return $this->builder->where('body', '=', $body);
	}

	#[Filter('horse_power', 'л.с.')]
	public function horsePower(int $horsePowerFrom, int $horsePowerTo): Builder
	{
		return $this->builder->whereBetween("horse_power", [$horsePowerFrom, $horsePowerTo]);
	}
	
	#[Filter('horse_power_from', 'л.с.')]
	public function horsePowerFrom(int $horsePowerFrom): Builder
	{
		return $this->builder->where("horse_power", '>=', $horsePowerFrom);
	}
	
	#[Filter('horse_power_to', 'л.с.')]
	public function horsePowerTo(int $horsePowerTo): Builder
	{
		return $this->builder->where("horse_power", '<=', $horsePowerTo);
	}

	#[Filter('transmission', 'Трансмиссия')]
	public function transmission(string $transmissionAlias = TransmissionEnum::AT->value): Builder
	{
		return $this->builder->where('transmission', '=', $transmissionAlias);
	}
	
	#[Filter('engine_type', 'Тип двигателя')]
	public function engineType(string $engineTypeAlias = EngineTypeEnum::GASOLINE->value): Builder
	{
		return $this->builder->where('engine_type', '=', $engineTypeAlias);
	}

	#[Filter('price_from', 'Цена от')]
	public function priceFrom(int $price): Builder
	{
		return $this->builder->where('price', '>=', $price);
	}

    #[Filter('price_to', 'Цена до')]
    public function priceTo(int $price): Builder
    {
        return $this->builder->where('price', '<=', $price);
    }
	
	#[Filter('wheel_drive', 'Привод')]
	public function drive(string $drive): Builder
	{
		return $this->builder->where('drive', '=', $drive);
	}
	
	#[Filter('fresh', 'Свежие тачки')]
	public function fresh(): Builder
	{
		return $this->builder->where(function($whereQuery) {
			$whereQuery->where('year', '>=', (int)config('info.fresh_year'))
			           ->where('run', '<=', (int)config('info.fresh_run'))
					   ->where('type', '!=', CarTypeEnum::VIRTUAL->value);
		});
	}
	
	#[Filter('not_fresh', 'За исключением свежих')]
	public function notFresh(): Builder
	{
		return $this->builder->whereNot(function($whereQuery) {
			$whereQuery->where('year', '>=', (int)config('info.fresh_year'))
			           ->where('run', '<=', (int)config('info.fresh_run'));
		})->where('type', '!=', CarTypeEnum::VIRTUAL->value);
	}
	
	#[Filter('virtual', 'Только виртуальные авто')]
	public function virtual(): Builder
	{
		return $this->builder->where('type', '=',CarTypeEnum::VIRTUAL->value);
	}
	
	#[Filter('hot_offer', 'Спецпредложение')]
	public function hotOffer(): Builder
	{
		return $this->builder->where('hot_offer', 1);
	}
	
	#[Filter('not_virtual', 'За исключением виртуальных')]
	public function notVirtual(): Builder
	{
		return $this->builder->where('type', '!=', CarTypeEnum::VIRTUAL->value);
	}
	
	/**
	 * @param int $year
	 * @return Builder
	 */
	#[Filter('year', 'Год')]
	public function year(int $year): Builder
	{
		return $this->builder->where('year', '=', $year);
	}
	
	#[Filter('year_from', 'Год от')]
	public function yearFrom(int $from): Builder
	{
		return $this->builder->where('year', '>=', $from);
	}
	
	#[Filter('year_to', 'Год до')]
	public function yearTo(?int $to = null): Builder
	{
		if (is_null($to)) {
			$to = Carbon::now()->year;
		}
		
		return $this->builder->where('year', '<=', $to);
	}
	
	#[Filter('owners_from', 'Владельцы от')]
	public function ownersFrom(int $from = 1): Builder
	{
		return $this->builder->where('owners', '>=',$from);
	}
	
	#[Filter('owners_to', 'Владельцы до')]
	public function ownersTo(int $to): Builder
	{
		return $this->builder->where('owners', '<=',$to);
	}
	
	#[Filter('run_from', 'Пробег от')]
	public function runFrom(int $from = 0): Builder
	{
		return $this->builder->where('run', '>=',$from);
	}
	
	#[Filter('run_to', 'Пробег до')]
	public function runTo(int $to): Builder
	{
		return $this->builder->where('run', '<=',$to);
	}
	
	/**
	 * @return Builder
	 */
	#[Filter('min_run', 'Минимальный пробег',target: FilterTargetEnum::USED)]
	public function minRun(): Builder
	{
		return $this->builder->where('run', '<', 30000);
	}
	
	/**
	 * @return Builder
	 */
	#[Filter('one_owner', 'Один владелец')]
	public function oneOwner(): Builder
	{
		return $this->builder->where('owners', '<', 2);
	}
	
	/**
	 * @return Builder
	 * @throws Exception
	 */
	#[Filter('five_year_old', 'Не старше 5 лет')]
	public function fiveYearsOld(): Builder
	{
		$thisYear = Carbon::now()->get('year');
		
		if (!is_int($thisYear)) {
			throw new Exception('$thisYear не int');
		}
		
		return $this->builder->where('year', '>=', $thisYear - 5)
		                     ->inRandomOrder(crc32(config('app.url')));
	}

#region sorting
	/**
	 * @param string $direction
	 * @return Builder
	 */
	#[Filter('order_year', 'Сортировка по году выпуска')]
	public function orderYear(string $direction = 'asc'): Builder
	{
		return $this->builder->reorder('year', $direction);
	}
	
	#[Filter('order_run', 'Сортировка по пробегу')]
	public function orderRun(string $direction = 'asc'): Builder
	{
		return $this->builder->reorder('run', $direction);
	}

	#[Filter('order_new', 'Сортировка по новизне')]
	public function orderNew(string $direction = 'desc'): Builder
	{
		return $this->builder;
	}

	#[Filter('order_brand', 'Сортировка по брендам')]
	public function orderBrand(string $direction = 'asc'): Builder
	{
		return $this->builder->orderBy('brand', $direction);
	}

	#[Filter('order_model', 'Сортировка по моделям')]
	public function orderModel(string $direction = 'asc'): Builder
	{
		return $this->builder->orderBy('slug', $direction);
	}

	/**
	 * @param string $direction
	 * @return Builder
	 */
	#[Filter('order_price', 'Сортировка по цене')]
	public function orderPrice(string $direction = 'asc'): Builder
	{
		return $this->builder->reorder('price', $direction);
	}
#endregion
}
