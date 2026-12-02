<?php

namespace Advensys\Corecar\Listeners;

use Advensys\Corecar\Events\AdvFeedEvents;
use Advensys\Corecar\Events\ReviewsUpdateEvent;
use App\Exceptions\Reporter;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Events\Dispatcher;
use Advensys\Corecar\Events\ParseFeedEvent;
use Advensys\Corecar\Events\UpdateCarsEvents;

class MonitoringSubscriber
{
	/**
	 * @throws GuzzleException
	 */
	public function handleFeedEvent(ParseFeedEvent $event): void
	{
		try {
			match ($event->getType()) {
				'start'   => $this->sendInfoToManager('start_prepare_feed'),
				'success' => $this->sendInfoToManager('finish_prepare_feed'),
				default   => $this->sendInfoToManager(
					'error',
					$this->error($event->getPayload())
				),
			};
		} catch (\Throwable $e) {
			Reporter::report($e, 'events');
		}
	}
	
	/**
	 * @throws GuzzleException
	 */
	public function handleCarUpdateEvent(UpdateCarsEvents $event): void
	{
		try {
			match ($event->getType()) {
				'start'                   => $this->sendInfoToManager('start_update_cars', $event->getPayload()),
				'updated', 'aggregate_eq' => false,
				'success'                 => $this->sendInfoToManager('finish_update_cars', $event->getPayload()),
				'delete'                  => $this->sendInfoToManager('delete_cars', $event->getPayload()),
				default                   => $this->sendInfoToManager(
					'error',
					$this->error($event->getPayload())
				),
			};
		} catch (\Throwable $e) {
			Reporter::report($e, 'events');
		}
	}
	
	public function handleAdvFeedEvents(AdvFeedEvents $event): void
	{
		try {
			match ($event->getType()) {
				'success'                 => $this->sendInfoToManager('adv_feed_generated', $event->getPayload()),
				default                   => $this->sendInfoToManager(
					'error',
					$this->error($event->getPayload())
				),
			};
		} catch (\Throwable $e) {
			Reporter::report($e, ['events', 'adv_feed']);
		}
	}
	
	public function handleReviewsUpdateEvents(ReviewsUpdateEvent $event): void
	{
		try {
			match ($event->getType()) {
				'success'                 => $this->sendInfoToManager('reviews_updated', $event->getPayload()),
				default                   => $this->sendInfoToManager(
					'error',
					$this->error($event->getPayload())
				),
			};
		} catch (\Throwable $e) {
			Reporter::report($e, ['events']);
		}
	}
	
	public function subscribe(Dispatcher $events): void
	{
		$events->listen(
			AdvFeedEvents::class,
			[self::class, 'handleAdvFeedEvents']
		);
		
		$events->listen(
			ParseFeedEvent::class,
			[self::class, 'handleFeedEvent']
		);
		
		$events->listen(
			UpdateCarsEvents::class,
			[self::class, 'handleCarUpdateEvent']
		);
	}
	
	/**
	 * @throws GuzzleException
	 */
	private function sendInfoToManager(string $event, int|string|array $payload = []): void
	{
		if (!is_array($payload)) {
			$payload = ['data' => $payload];
		}
		
		if (!array_key_exists('data', $payload)) {
			$_tmpPayload     = $payload;
			$payload         = [];
			$payload['data'] = $_tmpPayload;
		}
		
		$httpClient = new Client();
		
		$httpClient->post(rtrim((string) config('services.manager.url'), '/') . "/api/monitoring/$event", [
			'form_params' => [
				'payload' => $payload,
				'domain'  => config('info.domain'),
			]
		]);
	}
	
	private function error(\Throwable $e): string
	{
		Reporter::report($e, 'events');
		return "{$e->getMessage()} {$e->getFile()}:{$e->getLine()} Смотри лог.";
	}
}