<?php

namespace Advensys\Corecar\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use JetBrains\PhpStorm\ExpectedValues;
use Throwable;

class SiteEvents
{
	use Dispatchable;
	use InteractsWithSockets;
	use SerializesModels;
	
	public const TYPES = [
		'start',
		'success',
		'error'
	];
	
	public function __construct(
		#[ExpectedValues(self::TYPES)]
		private readonly string $type,
		private readonly array|int|string|Throwable|null $payload = null
	){}
	
	/**
	 * @return string
	 */
	public function getType(): string
	{
		return $this->type;
	}
	
	/**
	 * @return array|int|string|Throwable|null
	 */
	public function getPayload(): array|int|string|Throwable|null
	{
		return $this->payload;
	}
}