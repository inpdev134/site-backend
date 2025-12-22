<?php

namespace Advensys\Corecar\Listeners;

use Advensys\Corecar\Events\ParseFeedEvent;
use Advensys\Corecar\Events\UpdateCarsEvents;
use Advensys\Corecar\Services\ConsoleOutputService;
use App\Exceptions\Reporter;
use Exception;
use Illuminate\Events\Dispatcher;

/**
 * @psalm-suppress PossiblyInvalidArgument
 */
readonly class ConsoleEventSubscriber
{
	public function __construct(private ConsoleOutputService $service) {}
	
	/**
	 * @throws Exception
	 */
	public function handleFeedEvent(ParseFeedEvent $event): void
	{
		match ($event->getType()) {
			'start'   => $this->service->sendMessage('info', 'Обработка фида'),
			'success' => $this->service->sendMessage(
				'success',
				"Фид обработан, {$event->getPayload()} авто подготовлены для обновления",
			),
			default   => $this->service->sendMessage(
				'error',
				$this->error($event->getPayload())
			),
		};
	}
	
	/**
	 * @throws Exception
	 */
	public function handleCarUpdateEvent(UpdateCarsEvents $event): void
	{
		match ($event->getType()) {
			'start'        => $this->startCarsUpdate($event),
			'updated'      => $this->service->advanceProgressBar(),
			'success'      => $this->service->finishProgressBar(),
			'delete'       => false,
			'aggregate_eq' => $this->service->sendMessage(
				'info',
				'Заполнение таблицы aggregate_equipments_set'
			),
			default        => $this->service->sendMessage(
				'error',
				$this->error($event->getPayload())
			)
		};
	}
	
	public function subscribe(Dispatcher $events): void
	{
		$events->listen(
			ParseFeedEvent::class,
			[self::class, 'handleFeedEvent']
		);
		
		$events->listen(
			UpdateCarsEvents::class,
			[self::class, 'handleCarUpdateEvent']
		);
	}
	
	private function error(array|\Throwable $e): string
	{
		if (is_array($e)) {
			return json_encode($e, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		}
		
		Reporter::report($e, 'events');
		return "{$e->getMessage()} {$e->getFile()}:{$e->getLine()} Смотри лог.";
	}
	
	/**
	 * @throws Exception
	 */
	private function startCarsUpdate(UpdateCarsEvents $event): void
	{
		$this->service->sendMessage('title', 'Обновление склада из данных фида');
		$count = $event->getPayload();
		
		if (!is_int($count)) {
			throw new Exception('$count not int');
		}
		
		$this->service->createProgressBar($count);
	}
}
