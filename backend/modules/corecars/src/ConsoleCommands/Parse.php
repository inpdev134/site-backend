<?php
declare(strict_types=1);

namespace Advensys\Corecar\ConsoleCommands;

use Advensys\Corecar\Services\Import\AutoResources\AbstractResource;
use Advensys\Corecar\Services\ConsoleOutputService;
use Advensys\Corecar\Services\Import\ImportService;
use Illuminate\Console\Command;
use Illuminate\Container\Container;

class Parse extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'parse:update {resourceName}';
	
	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = 'Update changing cars data';
	
	/**
	 * Create a new command instance.
	 *
	 * @param Container $container
	 */
	public function __construct(private readonly ImportService $importService)
	{
		parent::__construct();
	}
	
	/**
	 * Execute the console command.
	 *
	 * @param bool $forcedUpdate
	 * @return int
	 * @throws \Exception
	 * @throws \Throwable
	 */
	public function handle(bool $forcedUpdate = false): int
	{
		$argument = $this->argument('resourceName');
		
		if (!is_string($argument)) {
			throw new \Exception('argument не строка');
		}
		
		/** @var AbstractResource $resource */
		$resource = app()->get($argument);
		
		/** @var ConsoleOutputService $consoleOutput */
		$consoleOutput = app()->get(ConsoleOutputService::class);
		$consoleOutput->setConsoleOutput($this->output);
		
		$this->output->title('Обновление склада');
		
		$data = $resource
			->loadCarInfo($forcedUpdate)
			->getData();
		
		$this->importService->deleteCars($resource);
		$this->importService->saveCarsData( $data, $resource);
		
		$this->output->success('Импорт завершён успешно');
		
		return 0;
	}
}
