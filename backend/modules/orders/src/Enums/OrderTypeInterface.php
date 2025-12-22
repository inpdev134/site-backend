<?php

namespace Advensys\Orders\Enums;

interface OrderTypeInterface
{
	public static function labeledOptions();
	public static function options(): array;
	public function label(): string;
}