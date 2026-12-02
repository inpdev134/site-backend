<?php

namespace App\ManagerConfigs;

use Advensys\Corecar\Services\Import\AutoResources\AFeeds;
use Advensys\Corecar\Services\Import\ParseMethods\XMLParse;
use Advensys\Orders\Enums\Crm;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use stdClass;

/**
 * Загружает конфигурацию конкретного сайта из внешнего менеджера и подставляет её в config().
 *
 * Конфигурация кэшируется бесконечно по домену из APP_URL; сброс кэша выполняется
 * командой `php artisan optimize:clear`. Без доступного менеджера сайт работает
 * неполноценно: не заданы CRM, URL фида, города, телефон и мета-теги.
 */
class Config
{
	private \stdClass $result;
	
	public function __construct()
	{
		$domainCacheKey = md5(config('app.url'));
		$rawResult      = Cache::rememberForever('_manager_config_' . $domainCacheKey, function () {
			
			Cache::forget('_meta_');
			
			$httpClient    = new Client();
			$currentDomain = parse_url(config('app.url'), PHP_URL_HOST);
			$res           = $httpClient->post(rtrim((string) config('services.manager.url'), '/') . '/api/get-config', [
				'form_params' => [
					'config_type' => ['backend_content', 'content', 'frontend_hybrid'],
					'token'       => config('services.manager.token'),
					'domain'      => $currentDomain,
				]
			]);
			
			return $res->getBody()->getContents();
		});
		/** @var stdClass $result */
		$this->result = json_decode($rawResult);
	}
	
	public function getRawData(): stdClass
	{
		return $this->result;
	}
	
	public function setToConfig(): void
	{
		$commonContent   = $this->result->content;
		$landingContent  = $this->result->content?->landing;
		$backendContent  = $this->result->backend_content;
		$frontendContent = ($this->result->frontend_hybrid) ?? null;
		$url             = config('app.url');
		$domain          = parse_url($url, PHP_URL_HOST);
		
		$configData = [
			'info.domain'                                      => $domain,
			'info.backend_url'                                 => (config('app.is_landing') && $landingContent) ? $landingContent->ENV->API_URL : $commonContent->ENV->API_URL,
			'info.company.name'                                => (config('app.is_landing') && $landingContent) ? $landingContent->vars->site_name : $commonContent->vars->siteName,
			'info.company.city_rod'                            => $backendContent->cities->rod,
			'info.company.city_pred'                           => $backendContent->cities->pred,
			'info.credit_rate'                                 => (config('app.is_landing') && $landingContent)
				? (int)$landingContent->vars->credit->percent
				: (int)$commonContent->vars->credit->percent,
			'info.company.tel-call'                            => (config('app.is_landing') && $landingContent)
				? ($landingContent->vars->contact->phone) ?? '79111111111'
				: ($commonContent->vars->contact->phone) ?? '79111111111',
			'info.fresh_run'                                   => (int)$backendContent->fresh_run,
			'info.fresh_year'                                  => (int)$backendContent->fresh_year,
			'info.is_dark'									   => ($frontendContent?->THEME?->IS_DARK_THEME) ?? false,
			'info.marginality_default'                         => $backendContent?->marginality_default ?? null,
			'orders.crm_secret'                                => $backendContent->crm_secret,
			'orders.crm'                                       => $backendContent->crm_name,
			// Костыльненько. Завязка только на AFeeds, надо бы и другие источники учесть на будущее.
			"import_cars." . AFeeds::SLUG . ".base_import_url" => rtrim((string) config('services.manager.url'), '/') . '/feeds/',
			"import_cars." . AFeeds::SLUG . ".catalog"         => $backendContent->storage_file_path,
			'import_cars.' . AFeeds::SLUG . '.parser'          => XMLParse::class,
		];
		
		config($configData);
		
		$ordersCrm = Crm::from($backendContent->crm_name);
		
		config([
			'orders.crm'        => $ordersCrm,
			'orders.crm_secret' => $backendContent->crm_secret
		]);
		
		if (!Cache::get('_meta_')) {
			shell_exec(SITE_BASE_PATH . '/artisan app:set-meta-tags > /dev/null 2>&1 &');
			
			Cache::put('_meta_', true);
		}
	}
}