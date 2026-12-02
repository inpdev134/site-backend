<?php


namespace Advensys\Corecar\Services\Import\ParseMethods;

use Advensys\Corecar\Services\Import\Mappers\Mapper;
use Advensys\Corecar\Models\CheckUpdatedInterface;
use Advensys\Corecar\Services\Import\AutoResources\AbstractResource;
use Closure;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Class AbstractParse
 *
 * @property Mapper $mapper
 * @psalm-suppress PropertyNotSetInConstructor
 * @package Advensys\Corecar\Services\Import\ParseMethods
 */
abstract class AbstractParse implements ParseMethodInterface
{
	public const EXTENSION = '';
	private static array             $rawContent;
	protected string                 $source             = '';
	protected Mapper                 $mapper;
	protected ?CheckUpdatedInterface $updateModel        = null;
	protected ?AbstractResource      $updateResource     = null;
	protected string                 $sourceIdFieldName  = '';
	protected string                 $sourceUpdatedField = '';
	protected bool                   $forcedUpdate       = false;
	protected array                  $sourceIDs          = [];
	protected array                  $parsedData         = [];
	
	/**
	 * @throws GuzzleException
	 */
	public function __construct(string $source, bool $forcedUpdate = false)
	{
		$this->source       = $source;
		$this->forcedUpdate = $forcedUpdate;
		$this->validateSource($this->getContent());
	}
	
	/**
	 * @throws GuzzleException
	 * @throws Exception
	 */
	public function getContent(?string $source = null, bool $repeated = false): string
	{
		$source = ($source) ?? $this->source;
		if (empty(self::$rawContent[$source])) {
			try {
				$httpClient                = new Client();
				$response                  = $httpClient->get($source);
				self::$rawContent[$source] = $response->getBody()->getContents();
			} catch (Exception) {
				if (!$repeated) {
					return $this->getContent($source, true);
				}
				
				throw new Exception("failed download $source");
			}
		}
		
		return self::$rawContent[$source];
	}
	
	/**
	 * @throws Exception
	 */
	public function getType(): string
	{
		if (!defined('static::TYPE')) {
			throw new Exception('Constant TYPE not defined');
		}
		
		return static::TYPE;
	}
	
	public function getData(): array
	{
		return $this->parsedData;
	}
	
	public function getSourcesIDs(): array
	{
		return $this->sourceIDs;
	}
	
	/**
	 * @throws Exception
	 */
	public function setMapper(Mapper $mapper): ParseMethodInterface
	{
		if ($mapper->getType() !== $this->getType()) {
			throw new Exception('Неверный тип маппера');
		}
		
		$this->mapper = $mapper;
		
		return $this;
	}
	
	public function setUpdates(
		CheckUpdatedInterface $model, AbstractResource $resource, string $sourceIdFieldName, string $sourceUpdatedField
	): static {
		$this->updateModel        = $model;
		$this->updateResource     = $resource;
		$this->sourceIdFieldName  = $sourceIdFieldName;
		$this->sourceUpdatedField = $sourceUpdatedField;
		
		return $this;
	}
	
	/**
	 * @throws Exception
	 */
	protected function checkUpdated(string $sourceIdField, string $sourceUpdatedValue): bool
	{
		if ($this->forcedUpdate) {
			return true;
		}
		
		if (is_null($this->updateModel)) {
			throw new Exception('updateModel = null');
		}
		
		if (is_null($this->updateResource)) {
			throw new Exception('updateResource = null');
		}

		return $this->updateModel::checkUpdated($sourceIdField, $this->updateResource->getSlug(), $sourceUpdatedValue);
	}
	
	protected function is_closure(mixed $t): bool
	{
		return $t instanceof Closure;
	}
	
	abstract protected function validateSource(string $content): void;
	
	abstract protected function fillParsedData(): void;
}
