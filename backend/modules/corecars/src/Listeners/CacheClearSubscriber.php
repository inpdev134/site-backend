<?php

namespace Advensys\Corecar\Listeners;

use Advensys\Corecar\Events\UpdateCarsEvents;
use App\Exceptions\Reporter;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Artisan;

class CacheClearSubscriber
{
	public function handleCarUpdateEvent(UpdateCarsEvents $event): void
	{
		try {
			match ($event->getType()) {
				'start', 'success', 'delete' => $this->cacheClear(),
				default                      => false,
			};
		} catch (\Throwable $e) {
			Reporter::report($e, 'events');
		}
	}
	
	public function subscribe(Dispatcher $events): void
	{
		$events->listen(
			UpdateCarsEvents::class,
			[self::class, 'handleCarUpdateEvent']
		);
	}
	
	private function cacheClear(): void
	{
		Artisan::call('optimize:clear');
	}
}