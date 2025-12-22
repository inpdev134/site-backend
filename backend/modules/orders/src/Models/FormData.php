<?php
declare(strict_types=1);

namespace Advensys\Orders\Models;

use Advensys\Orders\Casts\UtmCast;
use Advensys\Orders\DTO\UtmDTO;
use Advensys\Orders\Enums\OrderType;
use Advensys\Orders\Enums\FormType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ClientInfo $client
 * @property FormType $form_type
 * @property OrderType $order_type
 * @property array $data
 * @property int $id
 * @property int $car_id
 * @property int $price
 * @property int $is_used
 * @property string $page_route
 * @property string $name
 * @property array $page_route_params
 * @property string $phone
 * @property string $virtual_referer
 * @property string $virtual_entry_point
 * @property int virtual_price
 * @property string $created_at
 *
 * @mixin Builder
 */
class FormData extends Model
{
	public const STATUS_RECEIVED = 'received';
	public const STATUS_EXPORTED = 'exported';
	
	protected $table    = 'form_data';
	protected $fillable = [
		'client_id',
		'name',
		'phone',
		'is_used',
		'order_type',
		'form_type',
		'page_route',
		'page_route_params',
		'page_number',
		'seconds_in_site',
		'model_version_key',
		'modification_key',
		'modification_key',
		'equipment_set_key',
		'price',
		'data',
		'status',
		'source_name',
		'source_id',
		'utm'
	];
	
	public $casts = [
		'data'              => 'array',
		'page_route_params' => 'array',
		'utm'               => UtmCast::class, // TODO нихрена не понятно зачем тут этот каст)). Но сносить пока не стоит.
	];
	
	public function __construct(array $attributes = [])
	{
		parent::__construct($attributes);
		
		/** @var OrderType $orderTypeEnum */
		$orderTypeEnum  = config('orders.order_type_enum');
		/** @var FormType $formTypeEnum */
		$formTypeEnum   = config('orders.form_type_enum');
		
		$this->casts['order_type'] = $orderTypeEnum;
		$this->casts['form_type']  = $formTypeEnum;
//		$this->attributes['utm']   = new UtmDTO();
	}
	
	/**
	 * @return BelongsTo<ClientInfo>
	 */
	public function client(): BelongsTo
	{
		return $this->belongsTo(ClientInfo::class, 'client_id');
	}
	
}
