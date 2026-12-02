<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use Medzuch\DhlExpress\Dto\Common\ServiceArea;

/**
 * One `shipmentDetails` entry from a Create Shipment response: the
 * routing and handling data DHL assigned to the shipment, useful when
 * rendering custom labels.
 *
 * Every field is optional. The origin and destination service areas
 * come from DHL's `serviceAreaCode` and are reported as `null` when
 * that code is missing.
 */
final readonly class ShipmentDetail
{
    /**
     * @param list<string>                  $serviceHandlingFeatureCodes
     * @param list<ValueAddedServiceDetail> $valueAddedServices
     */
    public function __construct(
        public array $serviceHandlingFeatureCodes = [],
        public ?float $volumetricWeight = null,
        public ?string $billingCode = null,
        public ?string $serviceContentCode = null,
        public ?ServiceArea $originServiceArea = null,
        public ?ServiceArea $destinationServiceArea = null,
        public ?string $dhlRoutingCode = null,
        public ?string $dhlRoutingDataId = null,
        public ?string $deliveryDateCode = null,
        public ?string $deliveryTimeCode = null,
        public ?string $productShortName = null,
        public array $valueAddedServices = [],
        public ?PickupDetails $pickupDetails = null,
    ) {
    }
}
