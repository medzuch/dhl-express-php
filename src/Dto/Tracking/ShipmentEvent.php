<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

use Medzuch\DhlExpress\Dto\Common\ServiceArea;

/**
 * A single event in a shipment's or piece's tracking history.
 *
 * `gmtOffset` (e.g. `+01:00`) is only present when the lookup asked for
 * `requestGMTOffsetPerEvent`; `signedBy` typically appears on the
 * delivery event. Both are `null` when DHL omits them.
 */
final readonly class ShipmentEvent
{
    /**
     * @param list<ServiceArea> $serviceAreas
     */
    public function __construct(
        public string $date,
        public string $time,
        public string $typeCode,
        public string $description,
        public ?string $gmtOffset = null,
        public array $serviceAreas = [],
        public ?string $signedBy = null,
    ) {
    }
}
