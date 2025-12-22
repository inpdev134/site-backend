<?php


namespace Advensys\Corecar\Services\Import\AutoResources;


use Advensys\Corecar\Services\Import\ParseMethods\ParseMethodInterface;

interface ParseAutoData
{
	public function parseAutoInfo(ParseMethodInterface $method): ParseAutoData;

	public function parseTechData(ParseMethodInterface $method): ParseAutoData;

	public function parseEquipment(ParseMethodInterface $method): ParseAutoData;

	public function getParsedData(): array;
}