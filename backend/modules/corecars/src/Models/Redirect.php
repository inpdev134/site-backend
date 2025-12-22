<?php

namespace Advensys\Corecar\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Redirect extends SiteModel
{
	protected $table = 'cars_redirect';

	protected $fillable = [
		'from', 'to'
	];
}
