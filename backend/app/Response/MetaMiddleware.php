<?php

namespace App\Response;

use Closure;
use Illuminate\Http\Request;
use App\Helpers\Meta;

class MetaMiddleware
{
	/**
	 * Handle an incoming request.
	 *
	 * @param \Illuminate\Http\Request $request
	 * @param \Closure $next
	 * @return mixed
	 * @throws \Exception
	 */
	public function handle(Request $request, Closure $next): mixed
	{
		if ($request->ajax()) {
			return $next($request);
		}
		
		$response    = $next($request);
		
		if ($request->has('meta')) {
			$url = $request->get('meta');
		}
		
	
		return $next($request);
	}
}