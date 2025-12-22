<?php

namespace Advensys\Corecar\ConsoleCommands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class SiteInit extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'site:init';
	
	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = '';
	
	public function handle(): int
	{
		Artisan::call('migrate');
		$sql = file_get_contents(__DIR__ . '/../../init.sql');
		DB::statement($sql);
		
		return 0;
	}
}