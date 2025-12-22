<?php

namespace App\Console\Commands;

use Advensys\Corecar\Models\Car;
use Advensys\Orders\Models\FormData;
use Illuminate\Console\Command;

class EntryPointCarId extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'app:entry-point-car-id';
	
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
		$formDatas = FormData::where('virtual_entry_point', '!=', '/')
		                     ->get();
		
		$count = $formDatas->count();
		
		$this->output->info("Всего: $count");
		
		$progressBar = $this->output->createProgressBar($count);
		
		file_put_contents(storage_path('/orders_car_ids.json'), '[');
		
		foreach ($formDatas as $order) {
			
			$result = [];
			
			$progressBar->advance();
			$entryPoint = $order->virtual_entry_point;
			
			if (parse_url($entryPoint, PHP_URL_PATH) === '/') {
				continue;
			}
			
			$explodedPath              = explode('/', parse_url($entryPoint, PHP_URL_PATH));
			$explodedPath              = array_filter($explodedPath, fn($item) => !empty($item));
	
			$lastElementFromEntryPoint = end($explodedPath);
			
			if (empty($lastElementFromEntryPoint)) {
				continue;
			}
			
			$query = parse_url($entryPoint, PHP_URL_QUERY);
			parse_str($query, $params);
			
			$result['yclid']             = (!empty($params['yclid'])) ? $params['yclid'] : null;
			$result['source_object_id']  = $order->id;
			$result['site_car_id_order'] = $order['virtual_car_id'];
			$result['car_id_order']      = $this->handleCarId($order['virtual_car_id']);
			
			$siteCarId = match (ctype_xdigit($lastElementFromEntryPoint)) {
				false => $this->parseMetaTag($entryPoint),
				true  => $lastElementFromEntryPoint
			};
			
			$result['site_car_id_entry_point'] = (is_bool($siteCarId) && !$siteCarId) ? null : $siteCarId;
			
			
			if (!empty($siteCarId) && $checkCar = Car::find($siteCarId)) {
				$result['car_id_entry_point'] = $checkCar->source_id;
			} else {
				$result['car_id_entry_point'] = $this->handleCarId($siteCarId);
			}
			
			file_put_contents(
				storage_path('/orders_car_ids.json'),
				json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . ',',
				FILE_APPEND
			);
			
		}
		
		file_put_contents(storage_path('/orders_car_ids.json'), ']', FILE_APPEND);
		
		$progressBar->finish();
	}
	
	private function handleCarId(?string $siteCarId): string|null
	{
		if ($siteCarId === 'null' || $siteCarId === null) {
			return null;
		}
		
		$domain = config('info.domain');
		return dechex(hexdec($siteCarId) ^ crc32($domain));
	}
	
	private function parseMetaTag(string $entryPointPath): false|string
	{
		$domain = config('info.domain');
		try {
			$tags = get_meta_tags("https://$domain$entryPointPath");
		} catch (\Throwable $e) {
			return false;
		}
		
		if (empty($tags['car-id'])) {
			return false;
		}
		
		return $tags['car-id'];
	}
}
