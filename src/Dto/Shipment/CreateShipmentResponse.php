<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use Medzuch\DhlExpress\Dto\Rate\EstimatedDeliveryDate;

/**
 * Response from POST `/shipments`.
 *
 * Mirrors `supermodelIoLogisticsExpressCreateShipmentResponse`.
 *
 * In `validateDataOnly=true` mode DHL returns the same response shape
 * with limited fields populated — typically `shipmentTrackingNumber`
 * is empty and only validation diagnostics flow back. Consumers should
 * treat empty strings on the optional fields as legitimate.
 *
 * `warnings` carries DHL's soft-validation messages from a successful
 * response as-is (empty when there are none); `url`,
 * `onDemandDeliveryURL` and `estimatedDeliveryDate` are `null` unless
 * DHL returns them (the estimate needs `estimatedDeliveryDate` requested).
 */
final readonly class CreateShipmentResponse
{
    /**
     * @param list<PackageResult>    $packages
     * @param list<ShipmentDocument> $documents
     * @param list<string>           $warnings
     * @param list<ShipmentCharge>   $shipmentCharges
     * @param list<ShipmentDetail>   $shipmentDetails
     */
    public function __construct(
        public string $shipmentTrackingNumber,
        public array $packages = [],
        public array $documents = [],
        public ?string $cancelPickupUrl = null,
        public ?string $trackingUrl = null,
        public ?string $dispatchConfirmationNumber = null,
        public array $warnings = [],
        public ?string $url = null,
        public ?string $onDemandDeliveryURL = null,
        public ?EstimatedDeliveryDate $estimatedDeliveryDate = null,
        public array $shipmentCharges = [],
        public ?BarcodeInfo $barcodeInfo = null,
        public array $shipmentDetails = [],
    ) {
    }
}
