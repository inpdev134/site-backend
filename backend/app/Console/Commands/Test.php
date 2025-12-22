<?php

namespace App\Console\Commands;

use Advensys\Corecar\Services\ReviewsService;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use stdClass;
use App\ManagerConfigs\Config;
use Advensys\Corecar\Models\Car;

class Test extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'app:test';
	
	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = 'Command description';
	
	/**
	 * Execute the console command.
	 */
	public function handle(): int
	{
		/** @var Car[] $cars */
		$cars = Car::where('type', 'moulage')->where('year', '<', 2010)->get();

		$urls = [];

		foreach ($cars as $car) {
			$urls[] = $car->getFrontendLink();
		}

		echo implode(PHP_EOL, $urls);


		return 0;


//		dd(config('info'));
//
//
//
//			$query   = "SHOW COLUMNS FROM cars;";
//		$pdo     = DB::getPdo();
//		$stmt    = $pdo->query($query);
//		$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
//
//		$columns = array_column($columns, 'Field');
//
//		return 0;
	}
	
	public function hlam()
	{
		$httpClient    = new Client();
		$currentDomain = parse_url(config('app.url'), PHP_URL_HOST);
		$res           = $httpClient->post('https://manager.cars.adsys.tech/api/get-config', [
			'form_params' => [
				'config_type' => ['backend_content', 'content'],
				'token'       => env('MANAGER_API_TOKEN'),
				'domain'      => $currentDomain,
			]
		]);
		
		$rawResult = $res->getBody()->getContents();
		
		/** @var stdClass $result */
		$result = json_decode($rawResult);
		
		dd($result->backend_content->storage_file_path);
	}
}
