<?php


namespace Advensys\Orders\Services\Orders;


use Advensys\Orders\Http\Middleware\RegisterCookie;
use Exception;
use Illuminate\Support\Facades\Cookie;

class CookieHelper
{
	/**
	 * @throws Exception
	 */
	public static function getCookieInfo(): array
	{
		$rawCookie = Cookie::get(RegisterCookie::getCookieName(), '[]');
		
		if (!is_string($rawCookie) && !is_null($rawCookie)) {
			throw new Exception('Кукисы не строка');
		}
		
		if (is_null($rawCookie)) {
			throw new Exception('$rawCookie null');
		}
		
		return json_decode($rawCookie, true);
	}
}
