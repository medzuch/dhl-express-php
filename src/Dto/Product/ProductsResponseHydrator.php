<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Product;

use Medzuch\DhlExpress\Dto\Rate\ProductDetailsHydrator;
use Medzuch\DhlExpress\Enum\RateNetworkTypeCode;
use Medzuch\DhlExpress\Support\HydrationHelper;

/**
 * Hydrates the `GET /products` JSON response into {@see ProductsResponse}.
 *
 * Stateless instance class (mirrors
 * {@see \Medzuch\DhlExpress\Dto\Rate\RatesResponseHydrator}); the
 * structures products share with rate quotes go through
 * {@see ProductDetailsHydrator} so both responses map them the same way.
 */
final class ProductsResponseHydrator
{
    public function __construct(
        private readonly ProductDetailsHydrator $productDetails = new ProductDetailsHydrator(),
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public function hydrate(array $body): ProductsResponse
    {
        $warnings = HydrationHelper::stringList($body['warnings'] ?? null);

        $rawProducts = $body['products'] ?? null;
        if (!is_array($rawProducts)) {
            return new ProductsResponse([], $warnings);
        }

        $products = [];
        foreach ($rawProducts as $rawProduct) {
            if (!is_array($rawProduct)) {
                continue;
            }

            /** @var array<string, mixed> $rawProduct */
            $rawNetworkTypeCode = HydrationHelper::stringField($rawProduct, 'networkTypeCode');
            $products[] = new Product(
                productName: HydrationHelper::stringField($rawProduct, 'productName'),
                productCode: HydrationHelper::stringField($rawProduct, 'productCode'),
                localProductCode: HydrationHelper::stringField($rawProduct, 'localProductCode'),
                localProductCountryCode: HydrationHelper::stringField($rawProduct, 'localProductCountryCode'),
                networkTypeCode: RateNetworkTypeCode::tryFrom($rawNetworkTypeCode),
                rawNetworkTypeCode: $rawNetworkTypeCode,
                isCustomerAgreement: (bool) ($rawProduct['isCustomerAgreement'] ?? false),
                serviceCodeMutuallyExclusiveGroups: $this->productDetails->hydrateMutuallyExclusiveGroups(
                    $rawProduct['serviceCodeMutuallyExclusiveGroups'] ?? null,
                ),
                serviceCodeDependencyRuleGroups: $this->productDetails->hydrateDependencyRuleGroups(
                    $rawProduct['serviceCodeDependencyRuleGroups'] ?? null,
                ),
                weight: $this->productDetails->hydrateWeight($rawProduct['weight'] ?? null),
                breakdown: $this->hydrateBreakdown($rawProduct['breakdown'] ?? null),
                pickupCapabilities: $this->productDetails->hydratePickupCapability(
                    $rawProduct['pickupCapabilities'] ?? null,
                ),
                deliveryCapabilities: $this->productDetails->hydrateDeliveryCapability(
                    $rawProduct['deliveryCapabilities'] ?? null,
                ),
            );
        }

        return new ProductsResponse($products, $warnings);
    }

    /**
     * @return list<ProductBreakdown>
     */
    private function hydrateBreakdown(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $lines = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            /** @var array<string, mixed> $entry */
            $lines[] = new ProductBreakdown(
                name: HydrationHelper::stringField($entry, 'name'),
                serviceCode: HydrationHelper::nullableStringField($entry, 'serviceCode'),
                localServiceCode: HydrationHelper::nullableStringField($entry, 'localServiceCode'),
                typeCode: HydrationHelper::nullableStringField($entry, 'typeCode'),
                serviceTypeCode: HydrationHelper::nullableStringField($entry, 'serviceTypeCode'),
                isCustomerAgreement: HydrationHelper::nullableBoolField($entry, 'isCustomerAgreement'),
                isMarketedService: HydrationHelper::nullableBoolField($entry, 'isMarketedService'),
                isBillingServiceIndicator: HydrationHelper::nullableBoolField($entry, 'isBillingServiceIndicator'),
            );
        }

        return $lines;
    }
}
