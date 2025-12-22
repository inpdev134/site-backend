<?php

namespace App\Response;

use Illuminate\Support\Facades\Facade;

/**
 * @method static get()
 * @method static string|false getMaskFromUrl(string $url)
 */
class Meta extends Facade
{
	/**
	 * Получить зарегистрированное имя компонента.
	 *
	 * @return string
	 */
	protected static function getFacadeAccessor(): string { return MetaHelper::class; }
}