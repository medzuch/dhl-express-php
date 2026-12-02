<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

use Medzuch\DhlExpress\Dto\Common\ServiceArea;

/**
 * Shipper or receiver details on a tracked shipment
 * (`shipperDetails` / `receiverDetails`).
 */
final readonly class TrackingParty
{
    /**
     * @param list<ServiceArea> $serviceAreas
     */
    public function __construct(
        public ?string $name = null,
        public ?TrackingPostalAddress $postalAddress = null,
        public array $serviceAreas = [],
    ) {
    }
}
