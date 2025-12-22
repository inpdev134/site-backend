<?php

namespace Advensys\Corecar\Models;

use Exception;

trait ViewTrait
{
	/**
	 * @throws Exception
	 */
	public function update(array $attributes = [], array $options = [])
	{
		throw new Exception('Updates are not allowed');
	}
	
	/**
	 * @throws Exception
	 */
	public function save(array $options = [])
	{
		throw new Exception('Updates are not allowed');
	}
	
	/**
	 * @throws Exception
	 */
	public function delete()
	{
		throw new Exception('Deleting is not allowed');
	}
}