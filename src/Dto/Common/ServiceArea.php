<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Common;

/**
 * A DHL service area as returned in tracking and Create Shipment
 * responses: the 3-letter area `code` (PRG, BNE, …) plus whichever
 * description, facility and sort codes DHL includes at that location.
 *
 * Shared by tracking shipper/receiver details and events, and by the
 * Create Shipment origin/destination service areas. Not to be confused
 * with {@see \Medzuch\DhlExpress\Dto\Address\ServiceArea}, the
 * address-validation shape that carries a GMT offset instead.
 */
final readonly class ServiceArea
{
    public function __construct(
        public string $code,
        public ?string $description = null,
        public ?string $facilityCode = null,
        public ?string $inboundSortCode = null,
        public ?string $outboundSortCode = null,
    ) {
    }
}
