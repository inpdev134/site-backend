<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Route;

class Profiling
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
		if (app()->isProduction()) {
			return $next($request);
		}
		
		if ($request->getPathInfo() === '/backend/export/crm') {
			return $next($request);
		}

		$response = $next($request);

		if ($response->getStatusCode() !== Response::HTTP_OK) {
			return $response;
		}

		$content = $response->getContent();
		$jsonContent = json_decode($content, true);

		if (!is_array($jsonContent)) {
			return $response;
		}

		if (defined('LARAVEL_START')) {
			$jsonContent['profiling']['response_time'] = (float) sprintf('%01.4f', microtime(true) - LARAVEL_START);
			$jsonContent['profiling']['memory'] = $this->formatBytes(memory_get_peak_usage());
		}

		return $response->setContent(json_encode($jsonContent));
    }
	
	private function formatBytes(int $bytes, int $precision = 2): string
	{
		$units = ['B', 'KB', 'MB', 'GB', 'TB'];
		$bytes = max($bytes, 0);
		$pow   = floor(($bytes ? log($bytes) : 0) / log(1024));
		$pow   = min($pow, count($units) - 1);
		$bytes /= (1 << (10 * $pow));
		
		return round($bytes, $precision) . " $units[$pow]";
	}
}
