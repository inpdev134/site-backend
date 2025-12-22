<?php

namespace App\Response;

use Advensys\Corecar\Models\Meta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Request;

class MetaHelper
{
	/**
	 * @var Collection<\App\Response\Meta>
	 */
	private readonly Collection $metaCollections;
	/**
	 * @var \App\Response\Meta|null
	 */
	private readonly ?Meta $meta;
	
	private array $matchMaskToPattern = [
		'{BRAND}'             => '\w+.?\w+',
		'{MODEL}'             => '\S+[^\/]',
		'{MODEL_VERSION_KEY}' => '(?:\w+\-)*\d',
		'{CAR_USED_ID}'       => '\w+',
		'{YEAR}'              => '\d+',
	];
	
	private array $forcedMeta = [];
	
	public function __construct()
	{
		$metaCollections = (app()->environment('production'))
			? Cache::rememberForever('_meta_tags', function () { return Meta::all(); })
			: Meta::all();
		
		$this->metaCollections = $metaCollections->sortBy(function (Meta $meta, int $key) {
			return -count(explode('/', $meta->mask));
		});
		
		$this->meta = $this->getMeta();
	}
	
	public function get(): ?Meta
	{
		return $this->meta;
	}
	
	
	/**
	 * @return string
	 */
	public function h1(): string
	{
		if (!empty($this->forcedMeta['h1'])) {
			return $this->forcedMeta['h1'];
		}
		
		// TODO определить тэг h1 по-умолчанию.
		return (!is_null($this->meta)) ? $this->meta->h1 : '';
	}
	
	/**
	 * @return string
	 */
	public function title(): string
	{
		if (!empty($this->forcedMeta['title'])) {
			return $this->forcedMeta['title'];
		}
		
		return (!is_null($this->meta)) ? $this->meta->title : config('info.company.name');
	}
	
	/**
	 * @return string
	 */
	public function description(): string
	{
		if (!empty($this->forcedMeta['description'])) {
			return $this->forcedMeta['description'];
		}
		
		return (!is_null($this->meta)) ? $this->meta->description : config('info.company.name');
	}
	
	/**
	 * @param string $title
	 * @param string $description
	 * @param string $h1
	 * @return void
	 */
	public function setMeta(string $title = '', string $description = '', string $h1 = ''): void
	{
		$this->forcedMeta = [
			'title'       => $title,
			'description' => $description,
			'h1'          => $h1,
		];
	}
	
	public function getMaskFromUrl(string $url): string|false
	{
		$meta = $this->getMetaFromUrl($url);
		
		if (is_null($meta)) {
			return false;
		}
		
		return $meta->mask;
	}
	
	private function getMeta(): ?Meta
	{
		$url = Request::get('meta');
		
		if (empty($url)) {
			return null;
		}
		
		return $this->getMetaFromUrl($url);
	}
	
	private function getMetaFromUrl(string $url)
	{
		$url = trim($url);
		
		if ($url !== '/') {
			$url = rtrim($url, "/");
		}
		
		if ($directMask = $this->metaCollections->firstWhere('mask', $url)) {
			return $directMask;
		}
		
		if (str_contains($url, 'year')) {
			unset($this->matchMaskToPattern['{CAR_USED_ID}']);
		}
		
		/** @var $pageMaskMatch array */
		$pageMaskMatch = $this->metaCollections->pluck('mask', 'page')->toArray();
		
		array_walk($pageMaskMatch, function (string &$mask, string $page) {
			
			$mask           = str_replace('/', '\/', $mask);
			
			$replaceStrings = array_map(
				fn(string $pattern) => $pattern,
				array_values($this->matchMaskToPattern)
			);
			
			$replaced       = str_replace(
				array_keys($this->matchMaskToPattern),
				$replaceStrings,
				$mask
			);
			
			$mask = "(?<$page>^$replaced$)";
		});
		
		$pagePatterns = implode('|', $pageMaskMatch);
		
		preg_match_all("/$pagePatterns/", $url, $urlMaskMatches, PREG_UNMATCHED_AS_NULL);
		
		$result = array_filter(
			$urlMaskMatches,
			function (array $matches, string $pageString) use ($pageMaskMatch, $url) {
				if (!in_array($pageString, array_keys($pageMaskMatch))) {
					return false;
				}
				
				$firstEl = array_shift($matches);
				return $firstEl === $url;
			},
			
			ARRAY_FILTER_USE_BOTH
		);
		
		$keys = array_keys($result);
		$page = array_shift($keys);
		
		return $this->metaCollections->firstWhere('page', $page);
	}
}
