<?php
declare(strict_types=1);


namespace Advensys\Corecar\Services\Import\Mappers;


class HTMLMapper extends Mapper
{
	public const TYPE             = 'HTML';
	public const ELEMENT_KEY      = '_element';
	public const MULTI_VALUES_KEY = '_multiValues';

	public function map(array $rawMappedValues): void
	{
		foreach ($this->dto->getFields() as $field)
		{
			if (array_key_exists($field, $rawMappedValues))
			{
				$this->mappedValues[$field] =
					(!isset($this->mappedValues[$field]))
						? $this->mappedValues[$field] = []
						: $this->mappedValues[$field];

				if (is_array($rawMappedValues[$field]))
				{
					$this->mappedValues[$field] = $rawMappedValues[$field];
					$this->mappedValues[$field]['dtoClosure'] = $this->dto->setValueClosure($field);
				}

				continue;
			}

			if (!$this->getIgnoreDefaultMapping())
				$this->defaultMapping($field);
		}
	}
}