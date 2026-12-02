<?php

namespace Advensys\Corecar\Services\Import;

use SmartStorage\CommandsEnum;
use SmartStorage\SmartStorageClient;

/**
 * Формирует URL картинки через SmartStorage с учётом доменов, для которых
 * включён водяной знак (список задаётся в config/watermark.php).
 */
final readonly class WatermarkUrlBuilder
{
    /**
     * @param  array<int, string>  $watermarkDomains
     */
    public function __construct(private array $watermarkDomains) {}

    public static function fromConfig(): self
    {
        return new self((array) config('watermark'));
    }

    /**
     * Добавляет флаг WATERMARK только для «водяных» доменов и собирает публичный URL.
     */
    public function build(string $domain, int $commandValue, int|string $objectId, string $extension): string
    {
        if (in_array($domain, $this->watermarkDomains, true)) {
            $commandValue |= CommandsEnum::WATERMARK->value;
        }

        $crypt = SmartStorageClient::query($domain, $commandValue, $objectId)->url();
        $cdnUrl = rtrim((string) config('services.smartstorage.cdn_url', 'https://scdn.adsys.me'), '/');

        return "$cdnUrl/$domain/$crypt.$extension";
    }
}
