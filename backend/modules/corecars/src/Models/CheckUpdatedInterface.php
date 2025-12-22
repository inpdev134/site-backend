<?php
declare(strict_types=1);


namespace Advensys\Corecar\Models;


interface CheckUpdatedInterface
{
	public static function checkUpdated(string $sourceId, string $sourceName, string $sourceUpdatedValue): bool;
	public static function checkEmptyTable(): void;
	public static function isEmptyTable(): bool;
}
