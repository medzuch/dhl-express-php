<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

use Medzuch\DhlExpress\Enum\RateNetworkTypeCode;

/**
 * One quoted product entry returned by `/rates` or `/landed-cost`.
 *
 * Every nested structure is typed. `items` (item-level duties and
 * taxes) is only populated by `/landed-cost`; `pricingDate`,
 * capabilities and service rule groups appear when DHL returns them.
 */
final readonly class QuotedProduct
{
    /**
     * @param list<TotalPrice>             $totalPrices
     * @param list<TotalPriceBreakdown>    $totalPriceBreakdowns
     * @param list<DetailedPriceBreakdown> $detailedPriceBreakdowns
     * @param list<LandedCostItem>         $items    Item-level detail returned by /landed-cost
     * @param list<ServiceCodeMutuallyExclusiveGroup> $serviceCodeMutuallyExclusiveGroups
     * @param list<ServiceCodeDependencyRuleGroup>    $serviceCodeDependencyRuleGroups
     */
    public function __construct(
        public string $productName,
        public string $productCode,
        public ?string $localProductCode,
        public ?string $localProductCountryCode,
        public ?RateNetworkTypeCode $networkTypeCode,
        public string $rawNetworkTypeCode,
        public ?bool $isCustomerAgreement,
        public ?QuotedWeight $weight,
        public array $totalPrices,
        public array $totalPriceBreakdowns,
        public array $detailedPriceBreakdowns,
        public ?PickupCapability $pickupCapabilities,
        public ?DeliveryCapability $deliveryCapabilities,
        public ?EstimatedDeliveryDate $estimatedDeliveryDate,
        public array $items,
        public array $serviceCodeMutuallyExclusiveGroups = [],
        public array $serviceCodeDependencyRuleGroups = [],
        public ?string $pricingDate = null,
    ) {
    }
}
