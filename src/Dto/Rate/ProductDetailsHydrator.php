<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

use Medzuch\DhlExpress\Support\HydrationHelper;

/**
 * Hydrates the product-level structures that rate, landed-cost and
 * product-listing responses share, so {@see RatesResponseHydrator} and
 * {@see \Medzuch\DhlExpress\Dto\Product\ProductsResponseHydrator} map
 * them identically.
 *
 * Stateless instance class; every method is tolerant of missing or
 * malformed input and returns `null` or `[]` instead of throwing.
 */
final class ProductDetailsHydrator
{
    /**
     * @return list<ServiceCodeMutuallyExclusiveGroup>
     */
    public function hydrateMutuallyExclusiveGroups(mixed $rawGroups): array
    {
        $groups = [];
        foreach ($this->objectList($rawGroups) as $rawGroup) {
            $groups[] = new ServiceCodeMutuallyExclusiveGroup(
                serviceCodeRuleName: HydrationHelper::nullableStringField($rawGroup, 'serviceCodeRuleName'),
                description: HydrationHelper::nullableStringField($rawGroup, 'description'),
                serviceCodes: $this->serviceCodes($rawGroup['serviceCodes'] ?? null),
            );
        }

        return $groups;
    }

    /**
     * Groups without a `dependentServiceCode` are skipped: the rules
     * mean nothing without the service they apply to.
     *
     * @return list<ServiceCodeDependencyRuleGroup>
     */
    public function hydrateDependencyRuleGroups(mixed $rawGroups): array
    {
        $groups = [];
        foreach ($this->objectList($rawGroups) as $rawGroup) {
            $dependentServiceCode = HydrationHelper::stringField($rawGroup, 'dependentServiceCode');
            if ($dependentServiceCode === '') {
                continue;
            }

            $rules = [];
            foreach ($this->objectList($rawGroup['dependencyRuleGroup'] ?? null) as $rawRule) {
                $rules[] = new ServiceCodeDependencyRule(
                    dependencyRuleName: HydrationHelper::nullableStringField($rawRule, 'dependencyRuleName'),
                    dependencyDescription: HydrationHelper::nullableStringField($rawRule, 'dependencyDescription'),
                    dependencyCondition: HydrationHelper::nullableStringField($rawRule, 'dependencyCondition'),
                    requiredServiceCodes: $this->serviceCodes($rawRule['requiredServiceCodes'] ?? null),
                );
            }

            $groups[] = new ServiceCodeDependencyRuleGroup(
                dependentServiceCode: $dependentServiceCode,
                dependencyRuleGroup: $rules,
            );
        }

        return $groups;
    }

    public function hydrateWeight(mixed $raw): ?QuotedWeight
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new QuotedWeight(
            volumetric: HydrationHelper::floatField($raw, 'volumetric'),
            provided: HydrationHelper::floatField($raw, 'provided'),
            unitOfMeasurement: HydrationHelper::stringField($raw, 'unitOfMeasurement'),
        );
    }

    public function hydrateDeliveryCapability(mixed $raw): ?DeliveryCapability
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new DeliveryCapability(
            deliveryTypeCode: HydrationHelper::nullableStringField($raw, 'deliveryTypeCode'),
            estimatedDeliveryDateAndTime: HydrationHelper::nullableStringField($raw, 'estimatedDeliveryDateAndTime'),
            destinationServiceAreaCode: HydrationHelper::nullableStringField($raw, 'destinationServiceAreaCode'),
            destinationFacilityAreaCode: HydrationHelper::nullableStringField($raw, 'destinationFacilityAreaCode'),
            deliveryAdditionalDays: HydrationHelper::floatField($raw, 'deliveryAdditionalDays'),
            deliveryDayOfWeek: HydrationHelper::intField($raw, 'deliveryDayOfWeek'),
            totalTransitDays: HydrationHelper::intField($raw, 'totalTransitDays'),
        );
    }

    public function hydratePickupCapability(mixed $raw): ?PickupCapability
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new PickupCapability(
            nextBusinessDay: HydrationHelper::nullableBoolField($raw, 'nextBusinessDay'),
            localCutoffDateAndTime: HydrationHelper::nullableStringField($raw, 'localCutoffDateAndTime'),
            pickupEarliest: HydrationHelper::nullableStringField($raw, 'pickupEarliest'),
            pickupLatest: HydrationHelper::nullableStringField($raw, 'pickupLatest'),
            pickupCutoffSameDayOutboundProcessing: HydrationHelper::nullableStringField(
                $raw,
                'pickupCutoffSameDayOutboundProcessing',
            ),
            originServiceAreaCode: HydrationHelper::nullableStringField($raw, 'originServiceAreaCode'),
            originFacilityAreaCode: HydrationHelper::nullableStringField($raw, 'originFacilityAreaCode'),
            pickupAdditionalDays: HydrationHelper::floatField($raw, 'pickupAdditionalDays'),
            pickupDayOfWeek: HydrationHelper::intField($raw, 'pickupDayOfWeek'),
        );
    }

    /**
     * Flattens DHL's `[{serviceCode: "II"}, …]` into `['II', …]`.
     *
     * @return list<string>
     */
    private function serviceCodes(mixed $rawCodes): array
    {
        $codes = [];
        foreach ($this->objectList($rawCodes) as $rawCode) {
            $code = HydrationHelper::stringField($rawCode, 'serviceCode');
            if ($code !== '') {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function objectList(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $objects = [];
        foreach ($raw as $entry) {
            if (is_array($entry)) {
                /** @var array<string, mixed> $entry */
                $objects[] = $entry;
            }
        }

        return $objects;
    }
}
