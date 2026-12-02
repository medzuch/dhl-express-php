<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

use Medzuch\DhlExpress\Dto\Common\Measurement;

/**
 * Per-shipment limits a service point accepts (`shipmentLimitations`),
 * each with DHL's unit of measure.
 */
final readonly class ShipmentLimitations
{
    public function __construct(
        public ?Measurement $maxNumberOfPieces = null,
        public ?Measurement $maxShipmentWeight = null,
    ) {
    }
}
