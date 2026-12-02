<?php

namespace Advensys\Corecar\Services\Import\AutoResources;

use Advensys\Corecar\Events\ParseFeedEvent;
use Advensys\Corecar\Services\Import\Mappers\Mapper;
use Advensys\Corecar\Services\Import\Mappers\XMLMapper;
use Advensys\Corecar\Models\Car;
use Advensys\Corecar\Services\Import\ParseMethods\XMLParse;
use Exception;
use GuzzleHttp\Exception\GuzzleException;

class NewCars extends AbstractResource
{
	public    const SLUG           = 'newcars';
	protected bool   $forcedUpdate = false;
	
	/**
	 * @throws Exception
	 */
	public function loadCarInfo(bool $forcedUpdate = false): AbstractResource
	{
		$this->forcedUpdate = $forcedUpdate;
		ParseFeedEvent::dispatch('start');
		try {
			$this->getAutoInfo();
		} catch (Exception|GuzzleException $e) {
			// Событие уведомляет мониторинг, исключение сохраняет ненулевой код выхода команды.
			ParseFeedEvent::dispatch('error', $e);
			throw $e;
		}
		return $this;
	}
	
	/**
	 * @throws Exception
	 */
	private function getAutoInfo(): void
	{
		$parser     = $this->parserFactory::setParser(
			$this->getParserClass(),
			$this->getFeedUrl(),
			$this->forcedUpdate
		);
		$this->data = $parser
			->setMapper($this->mapAutoInfoValues())
			->setUpdates(new Car(), $this, 'source_id', 'source_update_date')
			->parse()
			->getData();
		
		$this->sourceIDs = $parser->getSourcesIDs();
		
		ParseFeedEvent::dispatch('success', (string)count($this->data));
	}
	
	private function mapAutoInfoValues(): Mapper
	{
		$mapper = new XMLMapper($this->dto);
		$mapper
			->setPath([
				'cars',
				'car'
			])
			->map([]);
		
		return $mapper;
	}
}