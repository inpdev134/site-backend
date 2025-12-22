<?php

namespace Advensys\Corecar\Services;

use Exception;
use Illuminate\Console\OutputStyle;
use JetBrains\PhpStorm\ExpectedValues;
use Symfony\Component\Console\Helper\ProgressBar;

/**
 *
 */
class ConsoleOutputService
{
	public const EXPECTED_TYPE_MESSAGES = ['info', 'error', 'warning', 'success', 'text', 'title'];
	
	private ?OutputStyle $output = null;
	
	private ?ProgressBar $progressBar = null;
	
	/**
	 * @param OutputStyle $output
	 * @return $this
	 */
	public function setConsoleOutput(OutputStyle $output): static
	{
		$this->output = $output;
		return $this;
	}
	
	/**
	 * @param string $typeMessage
	 * @param string $message
	 * @throws Exception
	 */
	public function sendMessage(
		#[ExpectedValues(self::EXPECTED_TYPE_MESSAGES)]
		string $typeMessage,
		string $message
	): void {
		
		if (is_null($this->output)) {
			throw new Exception('Не назначен класс OutputStyle');
		}
		
		if (!in_array($typeMessage, self::EXPECTED_TYPE_MESSAGES)) {
			throw new Exception('Неверный тип сообщения консоли');
		}
		
		$this->output->$typeMessage($message);
	}
	
	/**
	 * @throws Exception
	 */
	public function createProgressBar(int $count): void
	{
		if (is_null($this->output)) {
			throw new Exception('Не назначен объект OutputStyle');
		}
		
		$this->progressBar = $this->output->createProgressBar($count);
		$this->progressBar->start();
	}
	
	/**
	 * @throws Exception
	 */
	public function advanceProgressBar(): void
	{
		if (is_null($this->progressBar)) {
			throw new Exception('Не назначен объект ProgressBar');
		}
		
		$this->progressBar->advance();
	}
	
	/**
	 * @throws Exception
	 */
	public function finishProgressBar(): void
	{
		if (is_null($this->progressBar)) {
			throw new Exception('Не назначен объект ProgressBar');
		}
		
		$this->progressBar->finish();
	}
}