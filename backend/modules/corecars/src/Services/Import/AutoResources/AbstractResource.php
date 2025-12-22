<?php


namespace Advensys\Corecar\Services\Import\AutoResources;


use Advensys\Corecar\DTO\CarVersionImportDTO;
use Advensys\Corecar\Services\Import\ParseMethods\AbstractParse;
use Advensys\Corecar\Services\Import\ParseMethods\ParserFactory;

/**
 * Class AbstractResource
 *
 * @property CarVersionImportDTO $dto
 * @property ParserFactory $parserFactory
 * @property CarVersionImportDTO[] $data
 * @property array $sourceIDs
 *
 * @package Advensys\Corecar\Services\Import\AutoResources
 */
abstract class AbstractResource
{
	public const SLUG = 'abstract';
	
	protected array $data;
	protected array $sourceIDs = [];

	public function __construct(
		protected readonly CarVersionImportDTO $dto,
		protected readonly ParserFactory $parserFactory
	){}

	public function getData(): array
	{
		return $this->data;
	}

	public function getSourcesIDs(): array
	{
		return $this->sourceIDs;
	}

	public function getSlug(): string
	{
		return static::SLUG;
	}
	
	public function getFeedUrl(): string
	{
		$slug = static::SLUG;
		return config("import_cars.$slug.base_import_url")
					. config("import_cars.$slug.catalog");
//					. $this->getParserClass()::EXTENSION; // TODO потом как-нибудь)).
	}
	
	/**
	 * @return class-string<AbstractParse>
	 */
	protected function getParserClass(): string
	{
		$slug = static::SLUG;
		return config("import_cars.$slug.parser");
	}

	abstract public function loadCarInfo(bool $forcedUpdate): AbstractResource;
}
