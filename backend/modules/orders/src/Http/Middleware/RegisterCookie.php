<?php
declare(strict_types=1);

namespace Advensys\Orders\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterCookie
{
	public const COOKIE_NAME_POSTFIX         = '_singularity';
	public const ANONYMOUS_USER_COOKIE_TOKEN = 'anonymous';
	public const EMPTY_USER_COOKIE_TOKEN     = 'empty_cookie';
	
	public static function getCookieName(): string
	{
		return config('info.domain') . '_' . self::COOKIE_NAME_POSTFIX;
	}
	
	/**
	 * Handle an incoming request.
	 *
	 * @param \Illuminate\Http\Request $request
	 * @param \Closure $next
	 * @return mixed
	 */
	public function handle(Request $request, Closure $next): mixed
	{
		$clientCookie = Cookie::get(self::getCookieName());
		
		if (!empty($clientCookie)) {
			return $next($request);
		}
		
		$entryPoint = $request->getSchemeAndHttpHost() . $request->getRequestUri();
		/** @var string $redirectRefer */
		$redirectRefer = request()->query->get('redir_referer', '');
		$referer       = $request->headers->get('referer', $redirectRefer);
		
		$cookieValue = json_encode([
			'referer'              => $referer,
			'entry_point'          => $entryPoint,
			'token'                => Hash::make($referer . $entryPoint . Str::random(8)),
			'orders_count'         => 0,
			'last_orders_datetime' => false,
		]);
		
		$make = Cookie::make(self::getCookieName(), $cookieValue);
		Cookie::queue($make);
		
		return $next($request);
	}
}
