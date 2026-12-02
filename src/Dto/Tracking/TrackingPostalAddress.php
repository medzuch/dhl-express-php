<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

/**
 * The postal address DHL reports for a tracked shipment's shipper or
 * receiver. Every field is optional because DHL often returns only
 * the city and country, or omits personal details entirely.
 */
final readonly class TrackingPostalAddress
{
    public function __construct(
        public ?string $cityName = null,
        public ?string $countyName = null,
        public ?string $postalCode = null,
        public ?string $provinceCode = null,
        public ?string $countryCode = null,
    ) {
    }
}
