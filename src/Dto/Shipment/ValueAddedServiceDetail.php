<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use Medzuch\DhlExpress\Enum\ServiceCode;

/**
 * A value-added service DHL confirmed in a Create Shipment
 * `shipmentDetails` entry.
 *
 * `serviceCode` is `null` for a code the enum does not (or no longer)
 * model; `rawServiceCode` always keeps DHL's string. The request-side
 * counterpart is {@see ValueAddedService}.
 */
final readonly class ValueAddedServiceDetail
{
    public function __construct(
        public ?ServiceCode $serviceCode,
        public string $rawServiceCode,
        public ?string $description = null,
    ) {
    }
}
