<?php
declare(strict_types=1);


namespace Advensys\Corecar\Services\Import\Mappers;

use Advensys\Corecar\DTO\CarVersionImportDTO;
use Exception;

abstract class Mapper
{
	public const TYPE = 'ABSTRACT';
	
	/**
	 * @var array<string, callable> $mappedValues
	 */
	protected array $mappedValues         = [];
	protected array $path                 = [];
	protected bool  $ignoreDefaultMapping = false;
	
	public function __construct(protected readonly CarVersionImportDTO $dto) {}
	
	
	public function getType(): string
	{
		return static::TYPE;
	}
	
	/**
	 * @return array<int, string>
	 */
	public function getPath(): array
	{
		return $this->path;
	}
	
	/**
	 * @param mixed $path
	 * @return Mapper
	 */
	public function setPath(array $path): Mapper
	{
		$this->path = $path;
		
		return $this;
	}
	
	public function getDTO(): CarVersionImportDTO
	{
		return $this->dto;
	}
	
	/**
	 * @throws Exception
	 */
	public function extractDTO(): CarVersionImportDTO
	{
		$newCopyDto = clone($this->dto);
		$this->dto->reset();
		return $newCopyDto;
	}
	
	public function getMappedValues(): array
	{
		return $this->mappedValues;
	}
	
	public function ignoreDefaultMapping(): Mapper
	{
		$this->ignoreDefaultMapping = true;
		
		return $this;
	}
	
	public function getIgnoreDefaultMapping(): bool
	{
		return $this->ignoreDefaultMapping;
	}
	
	public function map(array $rawMappedValues): void
	{
		foreach ($this->dto->getFields() as $field) {
			if (array_key_exists($field, $rawMappedValues)) {
				if ($rawMappedValues[$field] && !is_array($rawMappedValues[$field]))
					$this->mappedValues[$rawMappedValues[$field]] = $this->dto->setValueClosure($field);
//
//				if (is_array($rawMappedValues[$field]))
//					$this->mappedValues[$rawMappedValues[$field]]['dtoClosure'] = $this->dto->setValueClosure($field);
				
				continue;
			}
			
			if (!$this->getIgnoreDefaultMapping())
				$this->defaultMapping($field);
		}
	}
	
	protected function replaceDash(string $value): string
	{
		return str_replace('_', '-', $value);
	}
	
	protected function defaultMapping(string $field): void
	{
//		$key                      = $this->replaceDash($field);
		$this->mappedValues[$field] = $this->dto->setValueClosure($field);
	}
}