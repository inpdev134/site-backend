<?php


namespace Advensys\Corecar\Services\Import\ParseMethods;


use Advensys\Corecar\Services\Import\Mappers\HTMLMapper;


/**
 * Class HTMLParse
 *
 * @package Advensys\Corecar\Services\Import
 */
class HTMLParse extends AbstractParse implements ParseMethodInterface
{
	public const TYPE = 'HTML';
	public function parse(): ParseMethodInterface
	{
		return $this;
	}

	protected function fillParsedData(): void
	{

	}

	protected function validateSource(string $content): void
	{
		// TODO: Implement validateSource() method.
	}
}