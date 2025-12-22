<?php

namespace Advensys\Corecar\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $title
 * @property string $description
 * @property string $param_name
 * @property string $param_value
 */
class Meta extends SiteModel
{
	protected $table = 'meta';
	protected $guarded = ['*'];
	public $timestamps = false;
}