<?php
declare(strict_types=1);

namespace App\Console\Commands;

use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Services\CarsService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use SmartStorage\CommandsEnum;
use SmartStorage\SmartStorageClient;
use Spatie\ArrayToXml\ArrayToXml;

class MakeYandexXmlFeed extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'makefeed:yandex';
	
	/**
	 * The console command description.
	 *
	 * @var string|null
	 */
	protected $description = 'Генерировать yandex.xml';
	
	/**
	 * Create a new command instance.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly CarsService $carsService,
	)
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
		$feedName = 'yandex_all_' . substr(md5(config('app.url') . 'Omhf&h438H8fnNbGvSyfe7231kd-yandex'), 0, 10);
		Storage::disk('feeds')->put("feeds/$feedName.xml", $this->yandexXmlString());
		
		$this->output->success(config('app.url') . "/feeds/$feedName.xml");
		
		return 0;
	}
	
	private function yandexXmlString(): string
	{
		$cars = Car::whereRaw("length(vin) = 17")->get();
		
		
		$data = [];
		$domain       = config('info.domain');
		/** @var Car $car */
		foreach ($cars as $car)
		{
			if (strlen($car->vin) < 17) continue;
			
			$images = [];
			
			if (!empty($car->images))
			{
				foreach (json_decode($car->images) as $uuidWithExt) {
					$extension = preg_replace('/.*\./', '', $uuidWithExt);
					$uuid = preg_replace("/\.\w+$/", '', $uuidWithExt);
					$objectId = SmartStorageClient::getObjectId(
						$uuid, 0x5
					);
					$crypt = SmartStorageClient::query($domain, CommandsEnum::SIZE_NORMAL->value, $objectId)->url();
					$cdnUrl = rtrim((string) config('services.smartstorage.cdn_url', 'https://scdn.adsys.me'), '/');
					
					$images['image'][] = "$cdnUrl/$domain/$crypt.$extension";
				}
			}
			
			$carLink = "https://$domain/cars/{$car->brand}/{$car->model}/{$car->model_version_key}/{$car->car_id}/";
			
			srand(crc32($carLink));
			$rnd = rand(100, 999);
			preg_match('/(.{11})(\S\S\S)(.*)/i', $car->vin, $m);
			$vin = $m[1].$rnd.$m[3];
			
			$data['cars']['car'][] = [
				'vin'             => $vin,
				'mark_id'         => $car->brand_name,
				'folder_id'       => $car->model_name,
				'availability'    => 'в наличии',
				'custom'          => 'растаможен',
				'modification_id' => $car->volume_litres . ' ' . $car->transmission . " $car->engine_type ($car->horse_power л.с.)",
				'body_type'       => $car->body_name,
				'color'           => $car->color->label(),
				'year'            => $car->year,
				'price'           => intval($car->price),
			        'oldprice'        => intval($car->base_price),
				'currency'        => 'RUR',
				'url'             => $carLink,
				'images'          => $images
			];
		}
		
		return ArrayToXml::convert($data, 'data', false, 'UTF-8');
	}
}
