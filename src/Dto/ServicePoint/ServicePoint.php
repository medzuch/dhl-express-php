<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

use Medzuch\DhlExpress\Enum\ServicePointType;

/**
 * One DHL Service Point returned by `GET /servicepoints`.
 *
 * Captures the fields needed to display, route to, and decide
 * whether the facility is open or can take a shipment: capabilities,
 * contact details, shipment and piece limitations, holiday periods,
 * time zone and capacity status. Marketing fields (`promotion`,
 * `partner`, `translations`, map settings, HTML snippets) are
 * deliberately not modelled. Optional groups are `null` or `[]` when
 * DHL omits them.
 *
 * `servicePointType` is null when DHL returns a value outside the
 * documented enum; the raw string is preserved on
 * {@see $rawServicePointType}.
 */
final readonly class ServicePoint
{
    /**
     * @param list<OpeningTime>   $openingHours
     * @param list<HolidayPeriod> $holidayOpenPeriods
     * @param list<HolidayPeriod> $holidayClosedPeriods
     */
    public function __construct(
        public string $facilityId,
        public string $serviceAreaCode,
        public string $servicePointName,
        public string $localName,
        public ?ServicePointType $servicePointType,
        public string $rawServicePointType,
        public ?ServicePointAddress $address,
        public ?GeoLocation $geoLocation,
        public string $distance,
        public string $shippingCutOffTime,
        public array $openingHours,
        public ?ServicePointCapabilities $capabilities = null,
        public ?ServicePointContactDetails $contactDetails = null,
        public ?ShipmentLimitations $shipmentLimitations = null,
        public ?PieceLimitations $pieceLimitations = null,
        public ?string $chargeCode = null,
        public array $holidayOpenPeriods = [],
        public array $holidayClosedPeriods = [],
        public ?string $timeZone = null,
        public ?int $workWeekStart = null,
        public ?string $locatedAt = null,
        public ?CapacityStatus $capacityStatus = null,
    ) {
    }
}
