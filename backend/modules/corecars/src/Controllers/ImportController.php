<?php

namespace Advensys\Corecar\Controllers;

use Advensys\Corecar\DTO\AdvertFeed;
use Advensys\Corecar\Services\AdvertFeedService;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class ImportController extends Controller
{
	/**
	 * Проверяет общий секрет служебных API (IMPORT_SECRET).
	 *
	 * Пустое значение в конфиге всегда означает отказ в доступе: так окружение
	 * без настроенного секрета не открывает служебные роуты случайным запросам.
	 */
	public static function checkSecret(Request $request): void
	{
		$expected = config('services.import.secret');

		if (!is_string($expected) || $expected === '' ||
			!hash_equals($expected, (string) $request->input('secret'))) {
			abort(403);
		}
	}

	/**
	 * @throws Exception
	 */
	public function index(Request $request): JsonResponse
	{
		self::checkSecret($request);
		
		$mode = $request->post('mode', default: 'update');
		
		if (!in_array($mode, ['update', 'refresh'])) {
			throw new Exception('Некорректное значение в ключе mode');
		}
		
		$allUpdateProcessesCount    = shell_exec('ps aux | grep \'/artisan parse\' | grep -v grep | wc -l');
		$allUpdateProcessesCount    = (int)trim($allUpdateProcessesCount);
		$currentSiteUpdateProcesses = shell_exec('ps aux | grep \'' . base_path() . '/artisan parse\' | grep -v grep');
		
		// Если обновляется текущий сайт или общее количество процессов обновления склада больше 5 - отдаем ошибку.
		if (!empty($currentSiteUpdateProcesses) || $allUpdateProcessesCount >= 5) {
			return response()->json(['error' => 'busy'], status: 409);
		}
		
		exec(base_path() . "/artisan parse:$mode afeeds > /dev/null &");
		
		return response()->json();
	}
	
	public function advFeed(Request $request): JsonResponse
	{
		self::checkSecret($request);

		try {
			(new AdvertFeedService())->generateFeed(
				new AdvertFeed(
					$request->getHost(),
					$request->input('car_ids'),
					$request->input('feed_name'),
					$request->input('all_versions'),
					$request->input('images'),
				)
			);
			
			(new AdvertFeedService())->generateYmlFeed(
				new AdvertFeed(
					$request->getHost(),
					$request->input('car_ids'),
					$request->input('feed_name'),
					$request->input('all_versions'),
					$request->input('images'),
				)
			);
			
		} catch (\Throwable $e) {
			return response()->json(['error' => $e->getMessage()], status: 500);
		}
		
		
		return response()->json();
	}
	
	public function clearCache(Request $request): JsonResponse
	{
		self::checkSecret($request);
		
		try {
			Artisan::call('optimize:clear');
		} catch (\Throwable $exception) {
			report($exception);
			return response()->json(['error' => $exception->getMessage()], status: 500);
		}
		
		return response()->json();
	}
}