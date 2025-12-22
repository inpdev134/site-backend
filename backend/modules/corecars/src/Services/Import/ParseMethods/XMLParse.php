<?php
declare(strict_types=1);


namespace Advensys\Corecar\Services\Import\ParseMethods;

use Advensys\Dto\DTOInterface;
use DOMDocument;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Orchestra\Parser\Xml\Facade as XmlParser;
use SimpleXMLElement;
use Carbon\Carbon;


/**
 * Class XMLParse
 *
 * @property DTOInterface[] $parsedData
 *
 * TODO Сделать прокси на другие реализации парсера, а не только Simple XML
 * @package Advensys\Corecar\Services\Import\ParseMethods
 */
class XMLParse extends AbstractParse implements ParseMethodInterface
{
	public const TYPE      = 'XML';
	public const EXTENSION = '.xml';
	
	protected mixed $xml = '';
	
	/**
	 * @throws Exception
	 * @throws GuzzleException
	 */
	public function parse(): ParseMethodInterface
	{
		$rawContent = $this->getContent();

		if (empty($this->xml)) {
			$this->xml = XmlParser::extract($rawContent)->getContent();
		}

		$this->fillParsedData();

		return $this;
	}
	
	/**
	 * @throws Exception
	 */
	protected function fillParsedData(): void
	{
		if (is_null($this->updateModel)) {
			throw new Exception('updateModel is null. Возможно не вызван метод AbstractParse::setUpdates');
		}
		
		$values = $this->getValues();
		
		if (empty($values)) {
			throw new Exception('$values is empty');
		}
		
		$this->updateModel::checkEmptyTable();
        $sourceIdFieldName  = $this->sourceIdFieldName;
        $sourceUpdatedField = $this->sourceUpdatedField;
		
		$this->sourceIDs[] = array_map(fn(SimpleXMLElement $item) => (string)$item->$sourceIdFieldName, $values);
		$this->sourceIDs   = array_shift($this->sourceIDs);
		
		foreach ($values as $value)
		{
			if (empty($value->$sourceIdFieldName)) {
				continue;
			}

			if (
				!$this->updateModel::isEmptyTable()
				&&
				!$this->checkUpdated(
					 (string)$value->$sourceIdFieldName,
				(string)$value->$sourceUpdatedField
			)) {
				continue;
			}

			foreach ($this->mapper->getMappedValues() as $mapValue => $item)
			{
				$dtoClosure = (is_callable($item)) ? $item : $item['dtoClosure'];
			
				if (empty($value->$mapValue)) {
					continue;
				}
				
				if (!($value->$mapValue->children()))
				{
					$dtoClosure($value->$mapValue);
					continue;
				}
				
				$childElArray = (array)$value->$mapValue->children();
				$dtoClosure(reset($childElArray));
			}

			$this->parsedData[] = $this->mapper->extractDTO();
		}
	}
	
	/**
	 * @throws Exception
	 * @throws GuzzleException
	 */
	protected function validateSource(string $content, string $version = '1.0', string $encoding = 'utf-8'): void
	{
		$errors = 'empty content';
		
		if (!empty(trim($content))) {
			libxml_use_internal_errors(true);
			$doc = new DOMDocument($version, $encoding);
			$doc->loadXML($content);
			$errors = libxml_get_errors();
			libxml_clear_errors();
		}
		
		if (!empty($errors)) {
			throw new Exception('Файл xml содержит ошибки', 400);
		}
	}

	/**
	 * @return array<array-key, SimpleXMLElement>
	 */
	private function getValues(): array
	{
		$path   = $this->mapper->getPath();		
		$path = implode('/', $path);
		return  $this->xml->xpath("/data/$path");
	}
}
