<?php

namespace Advensys\Orders\DTO;

use Advensys\Corecar\Models\Car;
use Advensys\Dto\AbstractDTO;
use Advensys\Dto\DTOInterface;
use Advensys\Orders\Enums\FormType;
use Advensys\Orders\Enums\OrderType;
use App\Exceptions\Reporter;
use Exception;
use OpenApi\Attributes as OAT;

/**
 * @property bool $is_used
 * @property OrderType $order_type
 * @property FormType $form_type
 * @property string $page_route
 * @property array $page_route_params
 * @property int $page_number
 * @property int $seconds_in_site
 * @property string $name
 * @property string $phone
 * @property string $ym_client_id
 * @property int|null $car_id
 * @property int|null $price
 * @property int|null $referer
 * @property int|null $entry_point
 */
#[OAT\Schema(schema: 'FormDataDto')]
class FormDataDto extends AbstractDTO implements DTOInterface
{
	#[OAT\Property(description: 'Тип заявки')]
	protected OrderType    $order_type;
	#[OAT\Property(description: 'Тип формы')]
	protected FormType     $form_type;
	#[OAT\Property(description: 'Роут (урл) страницы с которой отправлена заявка')]
	protected string       $page_route        = '';
	protected array        $page_route_params = [];
	#[OAT\Property(description: 'Количество посещенных юзером страниц до того как оставить заявку (текущая включительно)')]
	protected ?int         $page_number       = null;
	#[OAT\Property(description: 'Количество секунд проведенных на сайте юзером до момента заявки')]
	protected ?int         $seconds_in_site   = 0;
	#[OAT\Property(description: 'Имя')]
	protected string       $name;
	#[OAT\Property(description: 'Телефон')]
	protected string       $phone;
	#[OAT\Property()]
	protected ?string      $ym_client_id      = 'unknown';
	#[OAT\Property()]
	protected ?string      $referer           = '';
	#[OAT\Property()]
	protected ?string      $entry_point       = '';
	#[OAT\Property()]
	protected ?string      $car_id            = null;
	protected ?string      $model_version_key = null;
	protected ?string      $modification_key  = null;
	protected ?string      $equipment_set_key = null;
	protected ?int         $price             = null;
	protected ?string      $source_name       = null;
	protected ?string      $source_id         = null;
	protected ?TrackingDTO $tracking          = null;
	protected ?int         $uid               = null;
	protected bool         $is_spam           = false;
	protected bool         $is_captcha        = false;
	
	/**
	 * @throws Exception
	 */
	public function __construct(array $data = [])
	{
		if (empty($data)) {
			$data = $this->toArray();
		}
		$data = $this->dataProcessing($data);
		/** @var TrackingDTO $tracking */
		$tracking = $this->fillDto($data, 'TrackingDTO');
		/** @var UtmDTO $utm */
		$utm = $this->fillDto($data, 'UtmDTO');
		
		$tracking->utm  = $utm;
		$this->tracking = $tracking;
		
		foreach ($data as $field => $value) {
			try {
				$this->setValue($field, $value);
			} catch (\Throwable $e) {
				Reporter::report($e, 'orders');
				continue;
			}
		}
	}
	
	private function dataProcessing(array $data): array
	{
		if (!isset($data['car_id']) || !$data['car_id']) {
			return $data;
		}
		
		$car = Car::withoutGlobalScopes()
		          ->withoutEagerLoads()
		          ->select([
			          'car_id',
			          'model_version_key',
			          'modification AS modification_key',
			          'equipment_set AS equipment_set_key',
			          'price',
			          'source_name',
			          'source_id',
			          //				  'vin',
			          //				  'year',
			          //				  'color',
			          //				  'owners',
			          //				  'run',
		          ])
		          ->where('car_id', $data['car_id'])
		          ->first();
		
		
		if (is_null($car)) {
			return $data;
		}
		
		$carArray = $car->toArray();
		
		
		return array_merge($carArray, $data);
	}
	
	private function fillDto(array &$data, string $dtoName): DTOInterface
	{
		$classDtoName = __NAMESPACE__ . "\\$dtoName";
		$dto          = new $classDtoName();
		foreach ($dto->getFields() as $prop) {
			if (empty($data[$prop])) {
				unset($data[$prop]);
				continue;
			}
			$dto->{$prop} = $data[$prop];
			unset($data[$prop]);
		}
		
		return $dto;
	}
	
}