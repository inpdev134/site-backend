<?php

namespace App\Http\Controllers;

use Advensys\Filters\FiltersDescription;
use AutoDB\Enums\TechDetailsTitle;
use Illuminate\Http\JsonResponse;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use OpenApi\Attributes as OA;
use OpenApi\Attributes\Schema;

class InitController extends Controller
{
	#[OA\Get(
		path: "/init",
		operationId: "init",
		summary: "Получить список авто по заданным фильтрам",
		tags: ["server_query"]
	)]
	#[OA\Response(
		response: 200,
		description: "Успешное выполнение запроса",
		content: new OA\JsonContent(allOf: [
			new Schema(type: 'array', items: new OA\Items(type: 'object'))
		])
	)]
	#[OA\Response(
		response: 500,
		description: "Что-то пошло не так",
	)]
	/**
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 */
	public function index(): JsonResponse
	{
		$filterDescriptionObject   = app()->get(FiltersDescription::class);
		$result                    = [];
		$result['info']            = config('info');
		$result['enabled_filters'] = [];

		foreach ($filterDescriptionObject->enabledFilters->unique('name') as $filter) {

			$params = array_map(function (array $param) {

				$required = (is_null($param['default']));
				return [
					'name'     => $param['name'],
					'type'     => $param['type'],
					'required' => $required
				];
			}, $filter->getMethodParams());

			$result['enabled_filters'][] = [
				'name'   => $filter->name,
				'label'  => $filter->label,
				'target' => $filter->target->getValue(),
				'params' => $params,
			];
		}

		$result['tech_details_enums'] = $this->techDetailsEnums();

		return response()->json($result);
	}
	public function getCounters(): JsonResponse
	{
		// Значения пока захардкожены: реестр счётчиков ещё не подключён.
		return response()->json([
			'metrika_id'        => 0,
			'metrika_target'    => 'all',
			'ecommerce_goal_id' => 0,
		]);
	}

	private function techDetailsEnums(): array
	{
		$result = [];

		foreach (TechDetailsTitle::cases() as $techDetail) {
			$typeArray = $techDetail->type();
			if ($typeArray['type'] !== 'enum') {
				continue;
			}
			$enumKeyLabels = [];
			foreach ($typeArray['enum']::cases() as $item) {
				$enumKeyLabels[$item->value] = $item->label();
			}
			$result[$techDetail->value] = $enumKeyLabels;
		}
		return $result;
	}
}
