<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Product;

/**
 * One line of a listed product's `breakdown[]`: the product or
 * value-added service and how DHL classifies it. Unlike a rate quote's
 * {@see \Medzuch\DhlExpress\Dto\Rate\BreakdownDetail}, the product
 * listing carries no prices. `serviceCode` is DHL's raw code.
 */
final readonly class ProductBreakdown
{
    public function __construct(
        public string $name,
        public ?string $serviceCode = null,
        public ?string $localServiceCode = null,
        public ?string $typeCode = null,
        public ?string $serviceTypeCode = null,
        public ?bool $isCustomerAgreement = null,
        public ?bool $isMarketedService = null,
        public ?bool $isBillingServiceIndicator = null,
    ) {
    }
}
