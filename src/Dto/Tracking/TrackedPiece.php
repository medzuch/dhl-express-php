<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

use Medzuch\DhlExpress\Dto\Common\Dimensions;

/**
 * One piece of a tracked shipment, returned when the lookup asks for a
 * piece-level tracking view.
 *
 * Weights and dimensions are in the piece's `unitOfMeasurements`
 * (`metric` / `imperial`). Every field except `events` is optional.
 */
final readonly class TrackedPiece
{
    /**
     * @param list<TrackingReference> $shipperReferences
     * @param list<ShipmentEvent>     $events
     */
    public function __construct(
        public ?int $number = null,
        public ?string $typeCode = null,
        public ?string $shipmentTrackingNumber = null,
        public ?string $trackingNumber = null,
        public ?string $description = null,
        public ?float $weight = null,
        public ?float $dimensionalWeight = null,
        public ?float $actualWeight = null,
        public ?Dimensions $dimensions = null,
        public ?Dimensions $actualDimensions = null,
        public ?string $unitOfMeasurements = null,
        public array $shipperReferences = [],
        public array $events = [],
    ) {
    }
}
