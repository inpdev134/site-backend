<?php
declare(strict_types=1);

namespace Advensys\Corecar\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends SiteModel
{
	protected $table      = 'reviews';
	protected $primaryKey = 'source_id';
	protected $fillable   = [
		'source_id',
		'version_id',
		'client_name',
		'car_name',
		'car_id',
		'image',
		'image_preview',
		'content',
		'published_at',
		'video',
		'created_at',
		'updated_at'
	];
	
	public static function getFillables(): array
	{
		return (new self())->fillable;
	}
}
