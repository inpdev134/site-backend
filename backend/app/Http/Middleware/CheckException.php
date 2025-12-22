<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckException
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
		if (!app()->isProduction()) {
			return $next($request);
		}
		
		try {
			$response = $next($request);
			
			if (isset($response->exception)) {
				report($response->exception);
				return response()->json(['error' => $response->exception->getCode()], Response::HTTP_INTERNAL_SERVER_ERROR);
			}
			
			return $response;
		}
		catch (\Throwable $exception) {
			report($exception);
			return response()->json(['error' => $exception->getCode()], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
    
    }
}
