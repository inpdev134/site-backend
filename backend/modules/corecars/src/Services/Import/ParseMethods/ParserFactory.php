<?php


namespace Advensys\Corecar\Services\Import\ParseMethods;


class ParserFactory
{
	/**
	 * @param class-string<ParseMethodInterface> $parserType
	 * @param string $source
	 * @param bool $forcedUpdate
	 * @return ParseMethodInterface
	 */
	public static function setParser(string $parserType, string $source, bool $forcedUpdate): ParseMethodInterface
	{
		return new $parserType($source, $forcedUpdate);
	}
}
