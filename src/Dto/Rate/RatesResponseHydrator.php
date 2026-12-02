<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

use Medzuch\DhlExpress\Enum\EstimatedDeliveryDateTypeCode;
use Medzuch\DhlExpress\Enum\RateCurrencyType;
use Medzuch\DhlExpress\Enum\RateNetworkTypeCode;
use Medzuch\DhlExpress\Support\HydrationHelper;

/**
 * Hydrates the shared `/rates` and `/landed-cost` JSON response into
 * the typed {@see RatesResponse} graph. Lives in the Dto namespace
 * because it is purely a data-shape concern.
 *
 * Stateless — every method is a pure mapping. Kept as instance
 * methods (not static) so it can be mocked or injected if a future
 * test needs it.
 */
final class RatesResponseHydrator
{
    public function __construct(
        private readonly ProductDetailsHydrator $productDetails = new ProductDetailsHydrator(),
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public function hydrate(array $body): RatesResponse
    {
        $products = [];
        $rawProducts = $body['products'] ?? null;
        if (is_array($rawProducts)) {
            foreach ($rawProducts as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                /** @var array<string, mixed> $entry */
                $products[] = $this->hydrateProduct($entry);
            }
        }

        $exchangeRates = [];
        $rawExchangeRates = $body['exchangeRates'] ?? null;
        if (is_array($rawExchangeRates)) {
            foreach ($rawExchangeRates as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                /** @var array<string, mixed> $entry */
                $exchangeRates[] = new RateExchangeRate(
                    currentExchangeRate: HydrationHelper::floatField($entry, 'currentExchangeRate') ?? 0.0,
                    currency: HydrationHelper::stringField($entry, 'currency'),
                    baseCurrency: HydrationHelper::stringField($entry, 'baseCurrency'),
                );
            }
        }

        $warnings = [];
        $rawWarnings = $body['warnings'] ?? null;
        if (is_array($rawWarnings)) {
            foreach ($rawWarnings as $warning) {
                if (is_string($warning)) {
                    $warnings[] = $warning;
                }
            }
        }

        return new RatesResponse(
            products: $products,
            exchangeRates: $exchangeRates,
            warnings: $warnings,
        );
    }

    /**
     * @param array<string, mixed> $raw
     */
    private function hydrateProduct(array $raw): QuotedProduct
    {
        $rawNetworkTypeCode = HydrationHelper::stringField($raw, 'networkTypeCode');

        return new QuotedProduct(
            productName: HydrationHelper::stringField($raw, 'productName'),
            productCode: HydrationHelper::stringField($raw, 'productCode'),
            localProductCode: HydrationHelper::nullableStringField($raw, 'localProductCode'),
            localProductCountryCode: HydrationHelper::nullableStringField($raw, 'localProductCountryCode'),
            networkTypeCode: RateNetworkTypeCode::tryFrom($rawNetworkTypeCode),
            rawNetworkTypeCode: $rawNetworkTypeCode,
            isCustomerAgreement: HydrationHelper::nullableBoolField($raw, 'isCustomerAgreement'),
            weight: $this->productDetails->hydrateWeight($raw['weight'] ?? null),
            totalPrices: $this->hydrateTotalPrices($raw['totalPrice'] ?? null),
            totalPriceBreakdowns: $this->hydrateTotalPriceBreakdowns($raw['totalPriceBreakdown'] ?? null),
            detailedPriceBreakdowns: $this->hydrateDetailedPriceBreakdowns($raw['detailedPriceBreakdown'] ?? null),
            pickupCapabilities: $this->productDetails->hydratePickupCapability($raw['pickupCapabilities'] ?? null),
            deliveryCapabilities: $this->productDetails->hydrateDeliveryCapability($raw['deliveryCapabilities'] ?? null),
            estimatedDeliveryDate: $this->hydrateEstimatedDeliveryDate($raw['estimatedDeliveryDate'] ?? null),
            items: $this->hydrateItems($raw['items'] ?? null),
            serviceCodeMutuallyExclusiveGroups: $this->productDetails->hydrateMutuallyExclusiveGroups(
                $raw['serviceCodeMutuallyExclusiveGroups'] ?? null,
            ),
            serviceCodeDependencyRuleGroups: $this->productDetails->hydrateDependencyRuleGroups(
                $raw['serviceCodeDependencyRuleGroups'] ?? null,
            ),
            pricingDate: HydrationHelper::nullableStringField($raw, 'pricingDate'),
        );
    }

    /**
     * @return list<TotalPrice>
     */
    private function hydrateTotalPrices(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $prices = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            /** @var array<string, mixed> $entry */
            $rawCurrencyType = HydrationHelper::stringField($entry, 'currencyType');
            $prices[] = new TotalPrice(
                currencyType: RateCurrencyType::tryFrom($rawCurrencyType),
                rawCurrencyType: $rawCurrencyType,
                priceCurrency: HydrationHelper::stringField($entry, 'priceCurrency'),
                price: HydrationHelper::floatField($entry, 'price') ?? 0.0,
            );
        }

        return $prices;
    }

    /**
     * @return list<TotalPriceBreakdown>
     */
    private function hydrateTotalPriceBreakdowns(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $rows = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            /** @var array<string, mixed> $entry */
            $rawCurrencyType = HydrationHelper::stringField($entry, 'currencyType');

            $items = [];
            $rawItems = $entry['priceBreakdown'] ?? null;
            if (is_array($rawItems)) {
                foreach ($rawItems as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    /** @var array<string, mixed> $item */
                    $items[] = new PriceBreakdownItem(
                        typeCode: HydrationHelper::stringField($item, 'typeCode'),
                        price: HydrationHelper::floatField($item, 'price') ?? 0.0,
                    );
                }
            }

            $rows[] = new TotalPriceBreakdown(
                currencyType: RateCurrencyType::tryFrom($rawCurrencyType),
                rawCurrencyType: $rawCurrencyType,
                priceCurrency: HydrationHelper::stringField($entry, 'priceCurrency'),
                priceBreakdown: $items,
            );
        }

        return $rows;
    }

    /**
     * @return list<DetailedPriceBreakdown>
     */
    private function hydrateDetailedPriceBreakdowns(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $rows = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            /** @var array<string, mixed> $entry */
            $rawCurrencyType = HydrationHelper::stringField($entry, 'currencyType');

            $details = [];
            $rawBreakdown = $entry['breakdown'] ?? null;
            if (is_array($rawBreakdown)) {
                foreach ($rawBreakdown as $detail) {
                    if (!is_array($detail)) {
                        continue;
                    }
                    /** @var array<string, mixed> $detail */
                    $details[] = $this->hydrateBreakdownDetail($detail);
                }
            }

            $rows[] = new DetailedPriceBreakdown(
                currencyType: RateCurrencyType::tryFrom($rawCurrencyType),
                rawCurrencyType: $rawCurrencyType,
                priceCurrency: HydrationHelper::stringField($entry, 'priceCurrency'),
                breakdown: $details,
            );
        }

        return $rows;
    }

    /**
     * Landed-cost `items[]`; entries without a numeric `number` are
     * skipped, since the number is what ties a result to its line item.
     *
     * @return list<LandedCostItem>
     */
    private function hydrateItems(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            /** @var array<string, mixed> $entry */
            $number = HydrationHelper::intField($entry, 'number');
            if ($number === null) {
                continue;
            }

            $breakdown = [];
            $rawBreakdown = $entry['breakdown'] ?? null;
            if (is_array($rawBreakdown)) {
                foreach ($rawBreakdown as $detail) {
                    if (is_array($detail)) {
                        /** @var array<string, mixed> $detail */
                        $breakdown[] = $this->hydrateBreakdownDetail($detail);
                    }
                }
            }

            $items[] = new LandedCostItem(number: $number, breakdown: $breakdown);
        }

        return $items;
    }

    /**
     * One `breakdown[]` row, shared by detailed price breakdowns and
     * landed-cost items.
     *
     * @param array<string, mixed> $detail
     */
    private function hydrateBreakdownDetail(array $detail): BreakdownDetail
    {
        $priceBreakdown = [];
        $rawInner = $detail['priceBreakdown'] ?? null;
        if (is_array($rawInner)) {
            foreach ($rawInner as $row) {
                if (!is_array($row)) {
                    continue;
                }
                /** @var array<string, mixed> $row */
                $priceBreakdown[] = new PriceBreakdownDetail(
                    priceType: HydrationHelper::nullableStringField($row, 'priceType'),
                    typeCode: HydrationHelper::nullableStringField($row, 'typeCode'),
                    price: HydrationHelper::floatField($row, 'price'),
                    rate: HydrationHelper::floatField($row, 'rate'),
                    basePrice: HydrationHelper::floatField($row, 'basePrice'),
                );
            }
        }

        return new BreakdownDetail(
            name: HydrationHelper::stringField($detail, 'name'),
            serviceCode: HydrationHelper::nullableStringField($detail, 'serviceCode'),
            localServiceCode: HydrationHelper::nullableStringField($detail, 'localServiceCode'),
            typeCode: HydrationHelper::nullableStringField($detail, 'typeCode'),
            serviceTypeCode: HydrationHelper::nullableStringField($detail, 'serviceTypeCode'),
            price: HydrationHelper::floatField($detail, 'price') ?? 0.0,
            priceCurrency: HydrationHelper::nullableStringField($detail, 'priceCurrency'),
            isCustomerAgreement: HydrationHelper::nullableBoolField($detail, 'isCustomerAgreement'),
            isMarketedService: HydrationHelper::nullableBoolField($detail, 'isMarketedService'),
            isBillingServiceIndicator: HydrationHelper::nullableBoolField($detail, 'isBillingServiceIndicator'),
            priceBreakdown: $priceBreakdown,
            tariffRateFormula: HydrationHelper::nullableStringField($detail, 'tariffRateFormula'),
        );
    }

    private function hydrateEstimatedDeliveryDate(mixed $raw): ?EstimatedDeliveryDate
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $rawTypeCode = HydrationHelper::stringField($raw, 'typeCode');

        return new EstimatedDeliveryDate(
            typeCode: EstimatedDeliveryDateTypeCode::tryFrom($rawTypeCode),
            rawTypeCode: $rawTypeCode,
            estimatedDeliveryDate: HydrationHelper::stringField($raw, 'estimatedDeliveryDate'),
        );
    }

}
