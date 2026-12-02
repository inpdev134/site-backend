<?php

namespace App\Filters;

use Advensys\Filters\Exceptions\FilterNotFound;
use Advensys\Filters\FilterHandler;
use RuntimeException;

/**
 * Преобразует «псевдотип» авто из URL/запроса в готовый FilterHandler.
 *
 * Псевдотип — это значения new/used/fresh/hot_offer/all (иногда с суффиксом -cars),
 * которые приходят с фронта. Внутри проекта режим site-модели зафиксирован как hybrid,
 * поэтому маппинг не зависит от конфигурации сайта.
 */
final class CarTypeFilterResolver
{
    /**
     * @throws FilterNotFound
     */
    public function resolve(?string $carPseudoType, ?string $routeName = null): FilterHandler
    {
        if (is_null($carPseudoType)) {
            return new FilterHandler(new CarFilters);
        }

        if (str_contains($carPseudoType, '-cars')) {
            $carPseudoType = str_replace('-cars', '', $carPseudoType);
        }

        // Временное правило: псевдотип fresh сейчас означает hot_offer.
        $carPseudoType = ($carPseudoType === 'fresh') ? 'hot_offer' : $carPseudoType;

        // Для карточки авто («new») фильтруется живая таблица cars, а не virtual_view.
        $filter = ($carPseudoType === 'new' && $routeName !== 'car.car_page')
        	? new VirtualFilters
        	: new CarFilters;

        $filterHandler = new FilterHandler($filter);

        match ($carPseudoType) {
            'fresh' => $filterHandler->setFilter('fresh'),
            'used' => $filterHandler->setFilter('not_virtual'),
            'new' => $filterHandler->setFilter('virtual'),
            'hot_offer' => $filterHandler->setFilter('hot_offer'),
            'all' => $filterHandler,
            default => throw new RuntimeException('Неверный псевдотип'),
        };

        return $filterHandler;
    }
}
