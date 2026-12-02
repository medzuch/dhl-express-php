<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

/**
 * One tax, discount or price component inside a {@see BreakdownDetail}
 * (`breakdown[].priceBreakdown[]`): the price type, DHL's type code,
 * the amount, and the rate and base price it was calculated from.
 */
final readonly class PriceBreakdownDetail
{
    public function __construct(
        public ?string $priceType = null,
        public ?string $typeCode = null,
        public ?float $price = null,
        public ?float $rate = null,
        public ?float $basePrice = null,
    ) {
    }
}
