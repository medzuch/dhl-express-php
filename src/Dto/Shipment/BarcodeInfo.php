<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

/**
 * Barcode contents returned by Create Shipment for callers that render
 * their own labels: the waybill number, origin/destination/service-type
 * and routing barcodes (base64), plus one barcode per piece in DHL's order.
 */
final readonly class BarcodeInfo
{
    /**
     * @param list<TrackingNumberBarcode> $trackingNumberBarcodes
     */
    public function __construct(
        public ?string $shipmentIdentificationNumberBarcodeContent = null,
        public ?string $originDestinationServiceTypeBarcodeContent = null,
        public ?string $routingBarcodeContent = null,
        public array $trackingNumberBarcodes = [],
    ) {
    }
}
