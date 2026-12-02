<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Orchestra\Parser\Xml\Facade as XmlParser;

class CheckFeedUrls extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'app:check-feed-urls {--filename=}';
	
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
		$feedContentRaw = file_get_contents(public_path('/feeds/' . $this->option('filename')));
		$xml            = XmlParser::extract($feedContentRaw)->getContent();
		$stringLen      = 100;
		foreach ($xml->cars->car as $carData) {
			$url     = (string)$carData->url;
			$urlLen  = strlen($url);
			$info    = $url . ' ';
			$info    = str_pad($info, $stringLen, '.');
			
			$this->output->write("$info");
			
			
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_HEADER, true);
			curl_setopt($ch, CURLOPT_NOBODY, true);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			$output   = curl_exec($ch);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			
			$this->output->write(' ' . $httpCode . PHP_EOL);
			
			if ($httpCode !== 200) {
				$this->error("$url $httpCode");
			}
		}

		return 0;
	}
}
