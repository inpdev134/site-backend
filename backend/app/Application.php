<?php

namespace App;

use App\Providers\ConfigManagerServiceProvider;
use Illuminate\Events\EventServiceProvider;
use Illuminate\Foundation\Application as BaseApplication;
use Illuminate\Log\Context\ContextServiceProvider;
use Illuminate\Log\LogServiceProvider;
use Illuminate\Routing\RoutingServiceProvider;
use RuntimeException;
use Illuminate\Foundation\Configuration\ApplicationBuilder;

/**
 * TODO Определить в одном месте путь к бекенду ('/backend')
 */
class Application extends BaseApplication
{
	/**
	 * Create a new Illuminate application instance.
	 *
	 * @param  string|null  $basePath
	 * @return void
	 */
	public function __construct($basePath = null)
	{
		$basePath = $basePath ?? SITE_BASE_PATH;
		parent::__construct($basePath);
	}
	
	public function basePath($path = ''): string
	{
		if ($path === 'app') {
			$path = "backend/$path";
		}
		return $this->joinPaths($this->basePath, $path);
	}
	
	/**
	 * Begin configuring a new Laravel application instance.
	 *
	 * @param string|null $basePath
	 * @return ApplicationBuilder
	 */
	public static function configure(?string $basePath = null): ApplicationBuilder
	{
		$basePath = match (true) {
			is_string($basePath) => $basePath,
			default              => static::inferBasePath(),
		};
		
		$app = (new static($basePath))
			->useAppPath(BACKEND_BASE_PATH . '/app')
			->useBootstrapPath(BACKEND_BASE_PATH . '/bootstrap')
			->useConfigPath(BACKEND_BASE_PATH . '/config')
			->useDatabasePath(BACKEND_BASE_PATH . '/database')
			->useEnvironmentPath(SITE_BASE_PATH)
			->usePublicPath(SITE_BASE_PATH . '/public')
			->useStoragePath(SITE_BASE_PATH . '/storage');
		
		return (new ApplicationBuilder($app))
			->withKernels()
			->withEvents()
			->withCommands()
			->withProviders();
	}
	
	/**
	 * Get the application namespace.
	 *
	 * @return string
	 *
	 * @throws RuntimeException
	 */
	public function getNamespace(): string
	{
		if (!is_null($this->namespace)) {
			return $this->namespace;
		}
		
		$composer = json_decode(file_get_contents($this->basePath('backend/composer.json')), true);
		
		foreach ((array)data_get($composer, 'autoload.psr-4') as $namespace => $path) {
			foreach ((array)$path as $pathChoice) {
				
				//TODO Какой-то костыль, надо бы выпилить.
				$pathChoice = "backend/$pathChoice";
				
				if (realpath($this->path()) === realpath($this->basePath($pathChoice))) {
					return $this->namespace = $namespace;
				}
			}
		}
		
		throw new RuntimeException('Unable to detect application namespace.');
	}
	
	/**
	 * Register all of the base service providers.
	 *
	 * @return void
	 */
	protected function registerBaseServiceProviders(): void
	{
		$this->register(new ConfigManagerServiceProvider($this));
		$this->register(new EventServiceProvider($this));
		$this->register(new LogServiceProvider($this));
		$this->register(new ContextServiceProvider($this));
		$this->register(new RoutingServiceProvider($this));
	}
	
	protected function bindPathsInContainer(): void
	{
		$this->instance('path', $this->path());
		$this->instance('path.base', $this->basePath());
		$this->instance('path.config', $this->configPath());
		$this->instance('path.database', $this->databasePath());
		$this->instance('path.public', $this->publicPath());
		$this->instance('path.resources', $this->resourcePath());
		$this->instance('path.storage', $this->storagePath());
		$this->useBootstrapPath(BACKEND_BASE_PATH . '/bootstrap');
		
		$this->useLangPath(value(function () {
			return is_dir($directory = $this->resourcePath('lang'))
				? $directory
				: $this->basePath('lang');
		}));
	}
}