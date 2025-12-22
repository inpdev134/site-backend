<?php
declare(strict_types=1);

namespace Advensys\Corecar\ConsoleCommands;

/**
 * @psalm-suppress PropertyNotSetInConstructor
 */
class ParseForcedUpdate extends Parse
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'parse:refresh {resourceName}';
	
	/**
	 * The console command description.
	 *
	 * @var string|null
	 */
	protected $description = 'Refresh all cars';
	
	/**
	 * Execute the console command.
	 *
	 * @param bool $forcedUpdate
	 * @return int
	 * @throws \Throwable
	 */
	public function handle(bool $forcedUpdate = false): int
	{
		return parent::handle(true);
	}
}
