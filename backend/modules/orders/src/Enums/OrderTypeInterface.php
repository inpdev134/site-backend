<?php

namespace Advensys\Orders\Enums;

interface OrderTypeInterface
{
	/**
	 * @return array<int|string, string>
	 */
	public static function labeledOptions();
	public static function options(): array;
	public function label(): string;
}