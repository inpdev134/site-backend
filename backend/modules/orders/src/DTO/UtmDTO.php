<?php

namespace Advensys\Orders\DTO;

use Advensys\Dto\AbstractDTO;
use Advensys\Dto\DTOInterface;
use OpenApi\Attributes as OAT;

/**
 * @property string $utm_source
 * @property string $utm_medium
 * @property string $utm_campaign
 * @property string $utm_term
 * @property string $utm_content
 *
 * @see https://habr.com/ru/companies/click/articles/478758/
 */
#[OAT\Schema(schema: 'UtmDTO')]
class UtmDTO extends AbstractDTO implements DTOInterface
{
	/**
	 * @param string $utm_source <b>Указывает на источник трафика</b>
	 * @param string $utm_medium <b>Определяет тип трафика</b>
	 * @param string $utm_campaign <b>Этот параметр нужен, чтобы указать к какой рекламной кампании относится ссылка</b>
	 * @param string|null $utm_term <b>Эта метка нужна для определения ключевого слова, по которому показывалось ваше рекламное объявление.</b>
	 * @param string|null $utm_content <b>Помогает различать объявления, если другие параметры идентичны.
	 *  Например, если в одной статье вы используете две рекламные ссылки,
	 *  то для отслеживания переходов по каждой из них
	 *  используйте метку utm_content с разными значениями для каждой ссылки.<b/>
	 */
	public function __construct(
		#region REQUIRED
		#[OAT\Property(description: 'Указывает на источник трафика')]
		protected string $utm_source    = '',
		#[OAT\Property(description: 'Определяет тип трафика')]
		protected string $utm_medium    = '',
		#[OAT\Property(description: 'Этот параметр нужен, чтобы указать к какой рекламной кампании относится ссылка')]
		protected string $utm_campaign  = '',
		#endregion OPTIONAL
		#[OAT\Property(description: 'Эта метка нужна для определения ключевого слова, по которому показывалось ваше рекламное объявление.')]
		protected ?string $utm_term     = null,
		#[OAT\Property(description: 'Помогает различать объявления, если другие параметры идентичны.')]
		protected ?string $utm_content  = null,
		protected array $first_utm      = [],
		protected array $last_utm       = [],
		#region
	) {}
	
}