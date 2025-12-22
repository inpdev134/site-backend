<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin Builder
 * @property string $local_image_path
 * @property string $local_image_preview_path
 */
class ReviewImagesComprasion extends Model
{
	protected $table = 'reviews_images_comparison';
	
	protected $fillable = [
		'owner_id',
		'version_id',
		'car_id',
		'car_name',
		'hash_content',
		'md5_image_path',
		'md5_image_preview_path',
		
		'local_image_path',
		'local_image_preview_path',
	];
	
	public static function getFillables(): array
	{
		return (new self())->fillable;
	}
	
}
