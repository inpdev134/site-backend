<?php
declare(strict_types=1);

namespace App\Console\Commands;

use Advensys\Corecar\Models\Car;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use SmartStorage\CommandsEnum;
use SmartStorage\SmartStorageClient;
use Spatie\ArrayToXml\ArrayToXml;
use Illuminate\Support\Str;


class MakeVkXmlFeed extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'makefeed:vk';
	
	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = 'Генерировать vk.xml';
	
	/**
	 * Create a new command instance.
	 *
	 * @return void
	 */
	public function __construct()
	{
		parent::__construct();
	}
	
	/**
	 * Execute the console command.
	 *
	 * @return int
	 */
	public function handle(): int
	{
		ini_set('memory_limit', '1024M');
		
		$feedName = 'vk_all_' . substr(md5(config('app.url') . 'Omhf&h438H8fnNbGvSyfe7231kd-vk'), 0, 10);
		Storage::disk('feeds')->put("feeds/$feedName.xml", $this->vkXmlString());
		
		$this->output->success(config('app.url') . "/feeds/$feedName.xml");
		
		return 0;
	}
	
	private function vkXmlString(): string
	{
		$cars = Car::whereRaw("length(vin) = 17")->get();
		
		$data   = [];
		$domain = config('info.domain');
		/** @var Car $car */
		foreach ($cars as $car) {
			if (strlen($car->vin) < 17) {
				continue;
			}
			
			$images = [];
			
			if (!empty($car->images)) {
				foreach (json_decode($car->images) as $uuidWithExt) {
					$extension = preg_replace('/.*\./', '', $uuidWithExt);
					$uuid      = preg_replace("/\.\w+$/", '', $uuidWithExt);
					$objectId  = SmartStorageClient::getObjectId(
						$uuid, 0x5
					);
					$crypt     = SmartStorageClient::query($domain, CommandsEnum::SIZE_NORMAL->value, $objectId)->url();
					$cdnUrl    = rtrim((string) config('services.smartstorage.cdn_url', 'https://scdn.adsys.me'), '/');
					
					$images['image'][] = "$cdnUrl/$domain/$crypt.$extension";
				}
			}
			
			
			$carLink = "https://$domain/cars/{$car->brand}/{$car->model}/{$car->model_version_key}/{$car->car_id}/";
			
			srand(crc32($carLink));
			$rnd = rand(100, 999);
			preg_match('/(.{11})(\S\S\S)(.*)/i', $car->vin, $m);
			$vin = $m[1] . $rnd . $m[3];
		
			$data['cars']['car'][] = [
				'unique_id'       => md5(config('info.domain') . $vin),
				//                'vin'             => $car->vin,
				'mark_id'         => $car->brand_name,
				'folder_id'       => Str::title($car->model_name),
				'availability'    => 'в наличии',
				'custom'          => 'растаможен',
				'modification_id' => $car->volume_litres . ' ' . $car->transmission . " $car->engine_type ($car->horse_power л.с.)",
				'body_type'       => match ($car->body_name) {
					'Хетчбек'    => 'хэтчбек',
					'Минивен'    => 'минивэн',
					'Компактвен' => 'компактвэн',
					default      => strtolower($car->body_name),
				},
				'color'           => $car->color->label(),
				'owners_number'   => match ($car->owners) {
					1       => 'Один владелец',
					2       => 'Два владельца',
					3       => 'Три владельца',
					default => 'Четыре и более',
				},
				'year'            => $car->year,
				'price'           => intval($car->price),
				'oldprice'	  => intval($car->base_price),
				'currency'        => 'RUR',
				'url'             => $carLink,
				'images'          => $images
			];
		}
		
		return ArrayToXml::convert($data, 'data', false, 'UTF-8');
	}
}
