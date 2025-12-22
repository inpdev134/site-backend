<?php

namespace App\Console\Commands;

use Advensys\Corecar\Enums\CarTypeEnum;
use Advensys\Corecar\Models\Car;
use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Models\FormData;
use AutoDB\Enums\EngineTypeEnum;
use AutoDB\Enums\TransmissionEnum;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class TmpSendPlex extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:tmp-send-plex';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
	    $formData = FormData::all();
		
		foreach ($formData as $data) {
			if (str_contains($data->name, 'Тест')) {
				continue;
			}
			
			$dto = new FormDataDto([
				'order_type' => 'credit',
				'form_type'  => 'popup',
				'name'       => $data->name,
				'phone'      => $data->phone,
			]);
			
			$this->plex($dto, $data);
		}
    }
	
	private function plex(FormDataDto $formDataDto, FormData $formDataModel): void
	{
		$car = !empty($formDataDto->car_id) ? Car::find($formDataDto->car_id) : null;
		
		$data = [
			'type'     => 'bank',
			'source'   => [
				'dealerId'  => config('plex.dealer_id'),
				'websiteId' => config('plex.website_id'),
			],
			'dateTime' => Carbon::parse($formDataModel->created_at)->setTimezone('UTC')->format('Y-m-d H:i:s'),
			'values'   => [
				'clientName'  => $formDataDto->name,
				'clientPhone' => $formDataDto->phone,
			],
			'offer'    => [
				'condition' => $this->plexCondition($car),
				'url'       => $formDataDto->page_route
			],
		];
		
		if (!empty($car)) {
			$data['offer']['mark']          = $car->brand_name;
			$data['offer']['model']         = $car->model_name;
			$data['offer']['generation']    = $car->generation_name;
			$data['offer']['bodyType']      = $car->body_name;
			$data['offer']['modification']  = $car->modification_name;
			$data['offer']['complectation'] = $car->equipment_set_name;
			$data['offer']['engineType']    = EngineTypeEnum::from($car->engine_type)->label();
			$data['offer']['enginePower']   = $car->horse_power;
			$data['offer']['engineVolume']  = $car->volume_litres;
			$data['offer']['gearbox']       = TransmissionEnum::from($car->transmission)->label();
			$data['offer']['price']         = $car->price;
			$data['offer']['year']          = $car->year;
			$data['offer']['run']           = $car->run;
			$data['offer']['color']         = ($car->color) ? $car->color->label() : '';
			$data['offer']['owners']        = (string)$car->owners;
		}
		
		$response = Http::withHeaders([
			'Authorization' => 'Bearer ' . config('plex.bearer_token'),
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
		])->post('https://app.plex-crm.ru/api/v3/contact/form', $data);
		
		if ($response->getStatusCode() === Response::HTTP_CREATED) {
			$formDataModel->status = 'exported';
			$formDataModel->save();
		}
		
		$res = $response->getBody()->getContents();
		
		if (!empty($res)) {
			file_put_contents(storage_path('/plex_response'), $res, FILE_APPEND);
		}
	}
	
	private function plexCondition(?Car $car = null): string
	{
		if (empty($car)) {
			return 'new';
		}
		
		if ($car->type === CarTypeEnum::VIRTUAL->value) {
			return 'new';
		}
		
		if ($car->year >= (int)config('info.fresh_year') && $car->run <= (int)config('info.fresh_run')) {
			return 'new';
		}
		
		return 'used';
	}
}
