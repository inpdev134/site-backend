<?php

namespace Advensys\Corecar\DTO;

use Advensys\Dto\AbstractDTO;

/**
 * @property string $host_name <b>Имя хоста на котором будет размещать фид. Обычно это хост бекенда</b>
 * @property array $car_ids <b>Массив car_id которые попадут в рекламный фид</b>
 * @property string $feed_name <b>Название файла фида</b>
 * @property bool $virtual_all_versions <b>Признак добавления в фид всех версий виртуальных авто по категории model_version_key,
 * если false -> в фид должна добавится первая самая дешёвая версия по заданному model_version_key</b>
 * @property array $images <b>Массив картинок для фида, если по конкретному car_id нет картинки -
 * в фиде должно присутствовать изображение цвета той категории model_version_key, к которой относится обрабатываемый car_id</b>
 *
 */
class AdvertFeed extends AbstractDTO
{
	public function __construct(
		protected string $host_name            = '',
		protected array  $car_ids              = [],
		protected string $feed_name            = '',
		protected bool   $virtual_all_versions = false,
		protected array  $images               = [],
	){}
}