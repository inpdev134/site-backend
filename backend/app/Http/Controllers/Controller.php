<?php

namespace App\Http\Controllers;

use Advensys\Filters\Exceptions\FilterNotFound;
use Advensys\Filters\FilterHandler;
use Advensys\Corecar\Services\CarsService;
use App\Exceptions\Reporter;
use App\Response\Meta;
use Exception;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use OpenApi\Annotations as OA;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @OA\Info(title="My First API", version="0.1")
 */
class Controller extends BaseController
{
	use AuthorizesRequests;
	use DispatchesJobs;
	use ValidatesRequests;
	
	protected FilterHandler $filterHandler;
	
	protected bool $detailed = false;
	
	public function __construct(
		protected readonly CarsService $service,
		protected readonly Request $request,
		
	) {}
	
	/**
	 * @param \Advensys\Filters\FilterHandler $filterHandler
	 */
	public function setFilterHandler(FilterHandler $filterHandler): static
	{
		$this->filterHandler = $filterHandler;
		
		return $this;
	}
	
	public function setDetailed(bool $detailed = true): void
	{
		$this->detailed = $detailed;
	}
	
	/**
	 * @throws Exception
	 */
	protected function returnCarDataView(string $view, array $additionalParams = []): View|Factory
	{
		$mainData = $this->extractData();
		
		return view($view, array_merge($mainData, $additionalParams));
	}
	
	/**
	 * @throws Exception
	 */
	protected function returnJsonData(array $additionalInfo = []): JsonResponse
	{
		return response()->json(array_merge($additionalInfo, $this->extractData(json: true)));
	}
	
	/**
	 * @throws Exception
	 */
	protected function extractData(bool $json = false): array
	{
		$skip         = (int)$this->request->get('skip');
		$limit        = (int)$this->request->get('limit');
		$filterResult = $this->service->getFilteredData(
			$this->filterHandler,
			skip: ($skip) ?: 0,
			limit: ($this->request->has('limit')) ? $limit : 8,
			detailed: $this->detailed,
		);
		$data         = $filterResult->carItems;
		$countAll     = $filterResult->countAll;
		$limit        = $filterResult->limit;
//		$filterData   = ($json) ? $this->filterHandler->getArrayFiltersAttributes()
//			: $this->filterHandler->getFiltersAttributes();
		
		$meta = Meta::get();
		
		return compact(['data', 'countAll', 'skip', 'limit', 'meta']);
	}
	
	/**
	 * @param string $name
	 * @param string|int|array $arguments
	 * @return Controller
	 * @throws ContainerExceptionInterface
	 * @throws NotFoundExceptionInterface
	 * @throws FilterNotFound
	 */
	protected function setFilter(string $name, string|int|array $arguments = []): self
	{
		try {
			$this->filterHandler->setFilter($name, $arguments);
		} catch (NotFoundExceptionInterface|ContainerExceptionInterface|FilterNotFound $e) {
			if (!app()->environment('production')) {
				throw $e;
			}
			Reporter::report($e, ['critical', 'site']);
		}
		
		return $this;
	}

}
