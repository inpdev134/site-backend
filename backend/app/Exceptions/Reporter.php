<?php

namespace App\Exceptions;

use Illuminate\Support\Facades\Log;
use JetBrains\PhpStorm\ExpectedValues;
use Throwable;

class Reporter
{
	/**
	 * Reports an exception to a specific channel.
	 *
	 * @param Throwable $e
	 * @param string $channel
	 * @param array $context
	 */
	public static function report(
		Throwable $exception,
		#[ExpectedValues(['default', 'single', 'critical', 'orders', 'orders_plex', 'import', 'site', 'adv_feed', 'events', 'reviews'])]
		array|string $channels = 'default',
		array $context = []
	): void {
		if (!is_array($channels)) {
			$channels = [$channels];
		}
		
		try {
			foreach ($channels as $channel) {
				self::saveToLog($exception, $channel, $context);
			}
		} catch (Throwable $e) {
			report($e);
		}
	}
	
	private static function saveToLog(Throwable $exception, string $channel = 'default', array $context = []): void
	{
		$exceptionContext = (method_exists($exception, 'context')) ? $exception->context() : [];
		
		Log::channel($channel)->error(
			$exception->getMessage(),
			array_merge(
				$exceptionContext,
				$context,
				['exception' => $exception],
			)
		);
	}
}