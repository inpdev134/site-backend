<?php

namespace Advensys\Orders\Casts;

use Advensys\Orders\DTO\UtmDTO;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class UtmCast implements CastsAttributes
{
	/**
	 * @inheritDoc
	 */
	public function get(Model $model, string $key, mixed $value, array $attributes): ?UtmDTO
	{
		if (! $value) {
			return null;
		}
		
		$value = json_decode($value);
		
		return new UtmDTO(
			utm_source: $value->utm_source,
			utm_medium: $value->utm_medium,
			utm_campaign: $value->campaign,
			utm_term: (!empty($value->utm_term)) ? $value->utm_term : null,
			utm_content: (!empty($value->utm_content)) ? $value->utm_content : null
		);
	}
	
	/**
	 * @inheritDoc
	 * @throws \Exception
	 */
	public function set(Model $model, string $key, mixed $value, array $attributes): string
	{
		if (! $value instanceof UtmDTO) {
			throw new \Exception("The provided value must be an instance of ".UtmDTO::class);
		}
		
		return json_encode($value->toArray());
	}
}