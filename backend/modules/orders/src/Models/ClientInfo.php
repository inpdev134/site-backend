<?php
declare(strict_types=1);

namespace Advensys\Orders\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $referer
 * @property string $entry_point
 * @property string $ip
 * @property int $id
 * @property string $ym_client_id
 */
class ClientInfo extends Model
{
	protected $table = 'clients';

	protected $fillable = [
		'ym_client_id',
		'ip',
		'referer',	
	];
}
