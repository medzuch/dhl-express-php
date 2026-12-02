<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

/**
 * The barcode content for one piece's tracking number, as base64,
 * keyed by the piece's `referenceNumber` when DHL provides it.
 */
final readonly class TrackingNumberBarcode
{
    public function __construct(
        public string $trackingNumberBarcodeContent,
        public ?int $referenceNumber = null,
    ) {
    }
}
