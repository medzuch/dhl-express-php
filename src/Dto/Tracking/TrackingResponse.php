<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

/**
 * One tracked shipment from `GET /shipments/{id}/tracking` or
 * `GET /tracking`.
 *
 * Everything after `$events` is optional: DHL returns it depending on
 * the tracking view and level of detail requested, and hydration
 * reports an omitted field as `null` or `[]`. Dates, timestamps and
 * `unitOfMeasurements` (`metric` / `imperial`) are DHL's strings.
 */
final readonly class TrackingResponse
{
    /**
     * @param list<ShipmentEvent>     $events
     * @param list<TrackingReference> $shipperReferences
     * @param list<string>            $childrenShipmentIdentificationNumbers
     * @param list<string>            $controlledAccessDataCodes
     * @param list<TrackedPiece>      $pieces
     */
    public function __construct(
        public string $shipmentTrackingNumber,
        public string $status,
        public string $description,
        public array $events,
        public ?string $shipmentTimestamp = null,
        public ?string $productCode = null,
        public ?TrackingParty $shipperDetails = null,
        public ?TrackingParty $receiverDetails = null,
        public ?float $totalWeight = null,
        public ?string $unitOfMeasurements = null,
        public array $shipperReferences = [],
        public ?int $numberOfPieces = null,
        public ?string $estimatedDeliveryDate = null,
        public array $childrenShipmentIdentificationNumbers = [],
        public array $controlledAccessDataCodes = [],
        public array $pieces = [],
    ) {
    }
}
