<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

use Medzuch\DhlExpress\Dto\Common\Dimensions;

/**
 * What a service point can handle (`servicePointCapabilities`): drop-off
 * and collection, shipping scope, label printing, receiver-paid,
 * accepted payment methods, access, and per-piece limits.
 *
 * Each flag is `null` when DHL omits it. The piece limits carry their
 * own units (`pieceWeightLimitUnit`, `pieceDimensionsLimitUnit`), as
 * DHL sends them. `capabilityCodes` is DHL's comma-separated code string.
 */
final readonly class ServicePointCapabilities
{
    public function __construct(
        public ?bool $shipmentDropOff = null,
        public ?bool $shipmentCollection = null,
        public ?bool $internationalShipping = null,
        public ?bool $domesticShipping = null,
        public ?bool $labelPrinting = null,
        public ?bool $receiverPaid = null,
        public ?bool $payWithCash = null,
        public ?bool $payWithCreditCard = null,
        public ?bool $payWithCheque = null,
        public ?bool $payWithMobile = null,
        public ?bool $payWithPayPal = null,
        public ?bool $parkingAvailable = null,
        public ?bool $disabledAccess = null,
        public ?float $pieceWeightLimit = null,
        public ?string $pieceWeightLimitUnit = null,
        public ?Dimensions $pieceDimensionsLimit = null,
        public ?string $pieceDimensionsLimitUnit = null,
        public ?int $pieceCountLimit = null,
        public ?string $capabilityCodes = null,
    ) {
    }
}
