<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

use Medzuch\DhlExpress\Enum\ShipmentReferenceTypeCode;

/**
 * A shipper reference on a tracked shipment or piece.
 *
 * `typeCode` is the enum case when the code is current, and `null` when
 * it is absent or one DHL has retired (e.g. `AAO`, still found on older
 * shipments); `rawTypeCode` always holds DHL's string, so callers never
 * lose a retired code. Same pattern as
 * {@see \Medzuch\DhlExpress\Dto\Rate\QuotedProduct::$rawNetworkTypeCode}.
 */
final readonly class TrackingReference
{
    public function __construct(
        public string $value,
        public ?ShipmentReferenceTypeCode $typeCode = null,
        public ?string $rawTypeCode = null,
    ) {
    }
}
