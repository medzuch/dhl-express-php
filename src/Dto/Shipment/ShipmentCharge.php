<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

/**
 * The shipment's estimated charge in one currency type, returned by
 * Create Shipment when rate estimates were requested
 * (`getRateEstimates=true`).
 *
 * `currencyType` is DHL's currency role (`BILLC` billing, `PULCL`
 * pickup-local, `BASEC` base); `priceCurrency` is the ISO currency code.
 */
final readonly class ShipmentCharge
{
    /**
     * @param list<ShipmentChargeBreakdown> $serviceBreakdown
     */
    public function __construct(
        public string $currencyType,
        public string $priceCurrency,
        public float $price,
        public array $serviceBreakdown = [],
    ) {
    }
}
