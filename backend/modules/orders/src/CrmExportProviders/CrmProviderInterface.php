<?php

namespace Advensys\Orders\CrmExportProviders;

use Illuminate\Http\Request;
use JetBrains\PhpStorm\ExpectedValues;

interface CrmProviderInterface
{
	public const METHOD                   = 'get';
	public const SECRET_FIELD_NAME        = 'secret';
	public const FROM_DATETIME_FIELD_NAME = 'from';
	
	public function __construct(Request $request);
	
	#[ExpectedValues(['json', 'xml'])]
	public function responseFormat(): string;
	
	public function getExportData(): array;
}