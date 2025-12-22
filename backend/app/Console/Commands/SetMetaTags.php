<?php

namespace App\Console\Commands;

use Advensys\Corecar\Models\Meta;
use App\ManagerConfigs\Config;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SetMetaTags extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'app:set-meta-tags';
	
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
		$backendContent = (new Config())->getRawData()->backend_content;
		
		
		foreach ($backendContent->meta as $item) {
			$itemArrayForUpdate = (array)$item;
			$page               = $itemArrayForUpdate['page'];
			unset($itemArrayForUpdate['page']);
			
//			Log::info(var_export((array)$item, true));
			
			$check = DB::table('meta')->where('page', $page)->first();

			if (!empty($check)) {
				DB::table('meta')->where('page', $page)->update($itemArrayForUpdate);
				
				continue;
			}
			
			Log::info(var_export((array)$item, true));
			
			DB::table('meta')->insertOrIgnore((array)$item);


//			Meta::updateOrCreate(['page' => $page], (array)$item);
		}
		
		Cache::put('_meta_', true);
	}
}
