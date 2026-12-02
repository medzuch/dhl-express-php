<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Rate;

use Medzuch\DhlExpress\Dto\Rate\QuotedProduct;
use Medzuch\DhlExpress\Dto\Rate\RatesResponseHydrator;
use PHPUnit\Framework\TestCase;

final class RatesResponseHydratorTest extends TestCase
{
    public function testProductExposesMutuallyExclusiveServiceGroups(): void
    {
        $groups = $this->product(0)->serviceCodeMutuallyExclusiveGroups;

        self::assertCount(1, $groups);
        self::assertSame('Exclusive Services', $groups[0]->serviceCodeRuleName);
        self::assertSame('Only one of these services can be selected', $groups[0]->description);
        self::assertSame(['II', 'IB'], $groups[0]->serviceCodes);
    }

    public function testProductExposesServiceDependencyRuleGroups(): void
    {
        $groups = $this->product(0)->serviceCodeDependencyRuleGroups;

        self::assertCount(1, $groups);
        self::assertSame('PZ', $groups[0]->dependentServiceCode);
        self::assertCount(1, $groups[0]->dependencyRuleGroup);
        $rule = $groups[0]->dependencyRuleGroup[0];
        self::assertSame('Labelfree and PLT rule', $rule->dependencyRuleName);
        self::assertSame('Labelfree requires Paperless Trade (PLT)', $rule->dependencyDescription);
        self::assertSame(
            'Must provide the requiredServiceCode if dependentServiceCode is provided',
            $rule->dependencyCondition,
        );
        self::assertSame(['WY'], $rule->requiredServiceCodes);
    }

    public function testProductWithoutRuleGroupsExposesEmptyLists(): void
    {
        $product = $this->product(1);

        self::assertSame([], $product->serviceCodeMutuallyExclusiveGroups);
        self::assertSame([], $product->serviceCodeDependencyRuleGroups);
    }

    public function testMalformedRuleGroupEntriesAreSkipped(): void
    {
        $product = (new RatesResponseHydrator())->hydrate([
            'products' => [[
                'serviceCodeMutuallyExclusiveGroups' => [
                    'junk',
                    ['serviceCodes' => ['junk', ['description' => 'no code'], ['serviceCode' => 'II']]],
                ],
                'serviceCodeDependencyRuleGroups' => [
                    'junk',
                    ['dependencyRuleGroup' => [['dependencyRuleName' => 'no dependent code']]],
                    ['dependentServiceCode' => 'PZ', 'dependencyRuleGroup' => ['junk', []]],
                ],
            ]],
        ])->products[0];

        self::assertCount(1, $product->serviceCodeMutuallyExclusiveGroups);
        self::assertNull($product->serviceCodeMutuallyExclusiveGroups[0]->serviceCodeRuleName);
        self::assertSame(['II'], $product->serviceCodeMutuallyExclusiveGroups[0]->serviceCodes);
        self::assertCount(1, $product->serviceCodeDependencyRuleGroups);
        self::assertSame('PZ', $product->serviceCodeDependencyRuleGroups[0]->dependentServiceCode);
        self::assertCount(1, $product->serviceCodeDependencyRuleGroups[0]->dependencyRuleGroup);
        self::assertSame([], $product->serviceCodeDependencyRuleGroups[0]->dependencyRuleGroup[0]->requiredServiceCodes);
    }

    public function testPickupCapabilitiesAreTyped(): void
    {
        $pickup = $this->product(0)->pickupCapabilities;

        self::assertNotNull($pickup);
        self::assertFalse($pickup->nextBusinessDay);
        self::assertSame('2026-10-28T17:00:00', $pickup->localCutoffDateAndTime);
        self::assertSame('09:30:00', $pickup->pickupEarliest);
        self::assertSame('16:00:00', $pickup->pickupLatest);
        self::assertSame('16:00:00', $pickup->pickupCutoffSameDayOutboundProcessing);
        self::assertSame('PRG', $pickup->originServiceAreaCode);
        self::assertSame('PR3', $pickup->originFacilityAreaCode);
        self::assertSame(0.0, $pickup->pickupAdditionalDays);
        self::assertSame(3, $pickup->pickupDayOfWeek);
    }

    public function testProductExposesPricingDate(): void
    {
        self::assertSame('2026-10-28', $this->product(0)->pricingDate);
    }

    public function testProductWithoutPickupCapabilitiesOrPricingDateReportsThemAsAbsent(): void
    {
        $product = $this->product(1);

        self::assertNull($product->pickupCapabilities);
        self::assertNull($product->pricingDate);
    }

    public function testLandedCostItemsAreTypedWithTheirBreakdowns(): void
    {
        $items = $this->product(0, 'landed-cost-quote.json')->items;

        self::assertCount(2, $items);
        self::assertSame(1, $items[0]->number);
        self::assertCount(1, $items[0]->breakdown);
        self::assertSame('DUTY', $items[0]->breakdown[0]->name);
        self::assertSame('DUTY', $items[0]->breakdown[0]->typeCode);
        self::assertSame(20.0, $items[0]->breakdown[0]->price);
        self::assertSame('((10 % COST))', $items[0]->breakdown[0]->tariffRateFormula);
        self::assertSame(10.0, $items[0]->breakdown[0]->priceBreakdown[0]->rate);
        self::assertSame(200.0, $items[0]->breakdown[0]->priceBreakdown[0]->basePrice);

        self::assertSame(2, $items[1]->number);
        self::assertCount(2, $items[1]->breakdown);
        self::assertSame(7.5, $items[1]->breakdown[0]->price);
        self::assertSame('VAT', $items[1]->breakdown[1]->name);
        self::assertSame([], $items[1]->breakdown[1]->priceBreakdown);
    }

    public function testRateResponseWithoutItemsExposesAnEmptyList(): void
    {
        self::assertSame([], $this->product(0)->items);
    }

    public function testDetailedBreakdownPriceBreakdownIsTyped(): void
    {
        $detail = $this->product(0)->detailedPriceBreakdowns[0]->breakdown[0];

        self::assertCount(2, $detail->priceBreakdown);
        self::assertSame('P', $detail->priceBreakdown[0]->priceType);
        self::assertSame('TAX', $detail->priceBreakdown[0]->typeCode);
        self::assertSame(21.7, $detail->priceBreakdown[0]->price);
        self::assertSame(21.0, $detail->priceBreakdown[0]->rate);
        self::assertSame(108.3, $detail->priceBreakdown[0]->basePrice);
        self::assertSame('DISCOUNT', $detail->priceBreakdown[1]->priceType);
        self::assertSame(-5.0, $detail->priceBreakdown[1]->price);
        self::assertNull($detail->priceBreakdown[1]->rate);
    }

    public function testItemsWithoutANumberAreSkipped(): void
    {
        $product = (new RatesResponseHydrator())->hydrate([
            'products' => [['items' => ['junk', ['breakdown' => []], ['number' => '3', 'breakdown' => ['junk']]]]],
        ])->products[0];

        self::assertCount(1, $product->items);
        self::assertSame(3, $product->items[0]->number);
        self::assertSame([], $product->items[0]->breakdown);
    }

    private function product(int $index, string $fixture = 'full-quote.json'): QuotedProduct
    {
        $contents = file_get_contents(__DIR__ . '/../../../Fixtures/rates/' . $fixture);
        if ($contents === false) {
            self::fail("Failed to load {$fixture}");
        }
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        $products = (new RatesResponseHydrator())->hydrate($decoded)->products;
        self::assertArrayHasKey($index, $products);

        return $products[$index];
    }
}
