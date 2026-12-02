<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Product;

use Medzuch\DhlExpress\Dto\Rate\DeliveryCapability;
use Medzuch\DhlExpress\Dto\Rate\PickupCapability;
use Medzuch\DhlExpress\Dto\Rate\QuotedWeight;
use Medzuch\DhlExpress\Dto\Rate\ServiceCodeDependencyRuleGroup;
use Medzuch\DhlExpress\Dto\Rate\ServiceCodeMutuallyExclusiveGroup;
use Medzuch\DhlExpress\Enum\RateNetworkTypeCode;

/**
 * One DHL product available for the requested shipment.
 *
 * `networkTypeCode` is `null` for a code the enum does not model;
 * `rawNetworkTypeCode` always keeps DHL's string (same pattern as
 * {@see \Medzuch\DhlExpress\Dto\Rate\QuotedProduct}). Weight,
 * breakdown and capabilities are `null` or `[]` when DHL omits them.
 */
final readonly class Product
{
    /**
     * @param list<ServiceCodeMutuallyExclusiveGroup> $serviceCodeMutuallyExclusiveGroups
     * @param list<ServiceCodeDependencyRuleGroup>    $serviceCodeDependencyRuleGroups
     * @param list<ProductBreakdown>                  $breakdown
     */
    public function __construct(
        public string $productName,
        public string $productCode,
        public string $localProductCode,
        public string $localProductCountryCode,
        public ?RateNetworkTypeCode $networkTypeCode,
        public string $rawNetworkTypeCode,
        public bool $isCustomerAgreement,
        public array $serviceCodeMutuallyExclusiveGroups = [],
        public array $serviceCodeDependencyRuleGroups = [],
        public ?QuotedWeight $weight = null,
        public array $breakdown = [],
        public ?PickupCapability $pickupCapabilities = null,
        public ?DeliveryCapability $deliveryCapabilities = null,
    ) {
    }
}
