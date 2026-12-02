<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

/**
 * Pickup-side capability summary for a quoted or listed product;
 * the counterpart of {@see DeliveryCapability}.
 *
 * Times are DHL's strings (`2026-10-28T17:00:00`, `09:30:00`);
 * `pickupDayOfWeek` is 1 (Monday) to 7.
 */
final readonly class PickupCapability
{
    public function __construct(
        public ?bool $nextBusinessDay = null,
        public ?string $localCutoffDateAndTime = null,
        public ?string $pickupEarliest = null,
        public ?string $pickupLatest = null,
        public ?string $pickupCutoffSameDayOutboundProcessing = null,
        public ?string $originServiceAreaCode = null,
        public ?string $originFacilityAreaCode = null,
        public ?float $pickupAdditionalDays = null,
        public ?int $pickupDayOfWeek = null,
    ) {
    }
}
