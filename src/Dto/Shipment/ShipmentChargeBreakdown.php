<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

/**
 * One line of a Create Shipment charge's `serviceBreakdown`: the
 * product or service name, its price in the charge's currency, and
 * DHL's type code (e.g. `FF` for fuel surcharge) when given.
 */
final readonly class ShipmentChargeBreakdown
{
    public function __construct(
        public string $name,
        public float $price,
        public ?string $typeCode = null,
    ) {
    }
}
