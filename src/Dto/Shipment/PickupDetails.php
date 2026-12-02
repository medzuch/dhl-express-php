<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

/**
 * Pickup timing DHL returns for a created shipment
 * (`shipmentDetails[].pickupDetails`).
 *
 * Times and the cut-off are DHL's strings (`2026-11-01T16:30:00`,
 * `09:00:00`, ISO-8601 duration `PT30M`). Day counts and days of week
 * (1 = Monday) are integers; DHL sends them as numeric strings.
 */
final readonly class PickupDetails
{
    public function __construct(
        public ?string $localCutoffDateAndTime = null,
        public ?string $cutoffTimeOffset = null,
        public ?string $pickupEarliest = null,
        public ?string $pickupLatest = null,
        public ?string $pickupCutoffSameDayOutboundProcessing = null,
        public ?int $totalTransitDays = null,
        public ?int $pickupAdditionalDays = null,
        public ?int $deliveryAdditionalDays = null,
        public ?int $pickupDayOfWeek = null,
        public ?int $deliveryDayOfWeek = null,
    ) {
    }
}
