<?php
declare(strict_types=1);


namespace Advensys\Corecar\Services\Import\ParseMethods;


use Advensys\Corecar\DTO\CarVersionImportDTO;
use Advensys\Corecar\Services\Import\Mappers\Mapper;
use Advensys\Corecar\Models\CheckUpdatedInterface;
use Advensys\Corecar\Services\Import\AutoResources\AbstractResource;

interface ParseMethodInterface
{
	public function setMapper(Mapper $mapper): ParseMethodInterface;
	
	public function setUpdates(
		CheckUpdatedInterface $model, AbstractResource $resource, string $sourceIdFieldName, string $sourceUpdatedField
	): ParseMethodInterface;
	
	public function parse(): ParseMethodInterface;
	public function getType(): string;

	/**
	 * @return CarVersionImportDTO[]
	 */
	public function getData(): array;

	public function getSourcesIDs(): array;
}
