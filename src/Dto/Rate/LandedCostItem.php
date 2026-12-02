<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

/**
 * Item-level landed-cost result (`products[].items[]` on a
 * `/landed-cost` response): the line item `number` from the request and
 * the duties, taxes and fees DHL calculated for it.
 */
final readonly class LandedCostItem
{
    /**
     * @param list<BreakdownDetail> $breakdown
     */
    public function __construct(
        public int $number,
        public array $breakdown = [],
    ) {
    }
}
