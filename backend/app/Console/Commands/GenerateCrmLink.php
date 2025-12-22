<?php

namespace App\Console\Commands;

use Advensys\Orders\CrmExportProviders\CrmProviderInterface;
use Advensys\Orders\Enums\Crm;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class GenerateCrmLink extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'app:generate-crm-link {--from=}';
	
	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = 'Command description';
	
	/**
	 * Execute the console command.
	 */
	public function handle(): void
	{
		
		$backendUrl = config('info.backend_url');
		$path       = parse_url(route('crm'), PHP_URL_PATH);
		$path       = str_replace('/backend', '', $path);
		$fullRoute  = $backendUrl . $path;
		
		/** @var Crm $crm */
		$crm       = config('orders.crm');
		$crmSecret = config('orders.crm_secret');
		
		/** @var class-string $crmProviderClassName */
		$crmProviderClassName  = $crm->providerClass();
		$secretFieldName       = $crmProviderClassName::SECRET_FIELD_NAME;
		$fromDateTimeFieldName = $crmProviderClassName::FROM_DATETIME_FIELD_NAME;
		$query                 = http_build_query([
			$secretFieldName       => $crmSecret,
			$fromDateTimeFieldName => Carbon::parse($this->option('from'))->startOfDay()->toDateTimeString(),
		]);
		
		$this->output->success("$fullRoute?$query");
	}
}
