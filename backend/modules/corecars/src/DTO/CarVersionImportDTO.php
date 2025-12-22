<?php
declare(strict_types=1);


namespace Advensys\Corecar\DTO;

use Advensys\Corecar\Enums\Availability;
use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Dto\AbstractDTO;
use Advensys\Dto\ClosureValues;
use Advensys\Dto\DTOInterface;
use AutoDB\Enums\ColorsEnum;
use Exception;
use ReflectionClass;

/**
 * @property string $model_version_key
 * @property string $modification_key
 * @property string $equipment_set_key
 * @property string $site_model_name
 * @property bool $is_used
 * @property Availability $availability
 * @property int $base_price
 * @property int $price
 * @property ?int $adv_marginality
 * @property ?string $source_id
 * @property string $source_update_date
 *
 * @property string $vin
 * @property string $year
 * @property ColorsEnum $color
 * @property int $owners
 * @property int $run
 * @property array $images
 *
 */
class CarVersionImportDTO extends AbstractDTO implements DTOInterface, ClosureValues
{
	protected string       $car_id             = '';
	protected CarTypeEnum  $type               = CarTypeEnum::MOULAGE;
	protected bool         $hot_offer          = false;
	protected string       $model_version_key  = '';
	protected string       $modification_key   = '';
	protected string       $equipment_set_key  = '';
	protected string       $site_model_name    = '';
	protected Availability $availability       = Availability::UNKNOWN;
	protected int          $base_price         = 0;
	protected int          $price              = 0;
	protected ?int         $adv_marginality    = null;
	protected ?string      $source_id          = null;
	protected string       $source_update_date = '';
	protected ?string      $vin                = null;
	protected ?string      $year               = null;
	protected ?ColorsEnum  $color              = null;
	protected int          $owners             = 0;
	protected int          $run                = 0;
	protected array        $images             = [];
	
	
	/** {@inheritDoc} */
	public function setValueClosure(string $field): callable
	{
		return function (mixed $value) use ($field) {
			$this->setValue($field, $value);
		};
	}
	
	/**
	 * @throws Exception
	 */
	public function reset(): void
	{
		foreach (new self() as $field => $value) {
			$this->$field = $value;
		}
	}
}
