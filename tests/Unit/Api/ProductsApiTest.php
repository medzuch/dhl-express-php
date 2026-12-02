<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Api;

use DateTimeImmutable;
use Http\Mock\Client as MockClient;
use Medzuch\DhlExpress\Api\ProductsApi;
use Medzuch\DhlExpress\Auth\Credentials;
use Medzuch\DhlExpress\ClientConfig;
use Medzuch\DhlExpress\Enum\ApiEnvironment;
use Medzuch\DhlExpress\Enum\DimensionUnit;
use Medzuch\DhlExpress\Enum\EstimatedDeliveryDateTypeCode;
use Medzuch\DhlExpress\Enum\RateNetworkTypeCode;
use Medzuch\DhlExpress\Enum\UnitSystem;
use Medzuch\DhlExpress\Enum\WeightUnit;
use Medzuch\DhlExpress\Exception\DhlErrorMapper;
use Medzuch\DhlExpress\Http\HttpTransport;
use Medzuch\DhlExpress\Http\MessageReferenceGenerator;
use Medzuch\DhlExpress\Http\RequestBuilder;
use Medzuch\DhlExpress\Http\ResponseParser;
use Medzuch\DhlExpress\ValueObject\AccountNumber;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use Medzuch\DhlExpress\ValueObject\Dimensions;
use Medzuch\DhlExpress\ValueObject\MessageReference;
use Medzuch\DhlExpress\ValueObject\PostalCode;
use Medzuch\DhlExpress\ValueObject\Weight;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class ProductsApiTest extends TestCase
{
    public function testHydratesProductsResponse(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('cz-to-us.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);

        $result = $this->callList($api);

        self::assertCount(3, $result->products);
        self::assertSame('EXPRESS WORLDWIDE', $result->products[0]->productName);
        self::assertSame('P', $result->products[0]->productCode);
        self::assertSame(RateNetworkTypeCode::TD, $result->products[0]->networkTypeCode);
        self::assertSame('TD', $result->products[0]->rawNetworkTypeCode);
        self::assertFalse($result->products[0]->isCustomerAgreement);
        self::assertSame('H', $result->products[2]->productCode);
        self::assertTrue($result->products[2]->isCustomerAgreement);
    }

    public function testFullProductExposesServiceRuleGroups(): void
    {
        $product = $this->listFixture('full-product.json')->products[0];

        self::assertCount(1, $product->serviceCodeMutuallyExclusiveGroups);
        self::assertSame('Exclusive Services', $product->serviceCodeMutuallyExclusiveGroups[0]->serviceCodeRuleName);
        self::assertSame(['II', 'IB'], $product->serviceCodeMutuallyExclusiveGroups[0]->serviceCodes);
        self::assertCount(1, $product->serviceCodeDependencyRuleGroups);
        self::assertSame('PZ', $product->serviceCodeDependencyRuleGroups[0]->dependentServiceCode);
        self::assertSame(['WY'], $product->serviceCodeDependencyRuleGroups[0]->dependencyRuleGroup[0]->requiredServiceCodes);
    }

    public function testFullProductExposesWeightBreakdownAndCapabilities(): void
    {
        $product = $this->listFixture('full-product.json')->products[0];

        self::assertNotNull($product->weight);
        self::assertSame(1.2, $product->weight->volumetric);
        self::assertSame(2.5, $product->weight->provided);
        self::assertSame('metric', $product->weight->unitOfMeasurement);

        self::assertCount(2, $product->breakdown);
        self::assertSame('EXPRESS WORLDWIDE', $product->breakdown[0]->name);
        self::assertSame('P', $product->breakdown[0]->serviceCode);
        self::assertSame('P', $product->breakdown[0]->localServiceCode);
        self::assertSame('EXPRESS WORLDWIDE', $product->breakdown[0]->typeCode);
        self::assertSame('XCH', $product->breakdown[0]->serviceTypeCode);
        self::assertFalse($product->breakdown[0]->isCustomerAgreement);
        self::assertTrue($product->breakdown[0]->isMarketedService);
        self::assertFalse($product->breakdown[0]->isBillingServiceIndicator);
        self::assertSame('II', $product->breakdown[1]->serviceCode);
        self::assertNull($product->breakdown[1]->isMarketedService);

        self::assertNotNull($product->pickupCapabilities);
        self::assertSame('2026-10-28T17:00:00', $product->pickupCapabilities->localCutoffDateAndTime);
        self::assertNotNull($product->deliveryCapabilities);
        self::assertSame(2, $product->deliveryCapabilities->totalTransitDays);
        self::assertSame('BTS', $product->deliveryCapabilities->destinationServiceAreaCode);
    }

    public function testProductWithoutDetailsReportsThemAsAbsent(): void
    {
        $product = $this->listFixture('cz-to-us.json')->products[0];

        self::assertNull($product->weight);
        self::assertSame([], $product->breakdown);
        self::assertNull($product->pickupCapabilities);
        self::assertNull($product->deliveryCapabilities);
    }

    public function testUnknownNetworkTypeKeepsTheRawCode(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream(
            '{"products": [{"productCode": "P", "networkTypeCode": "XX", "breakdown": ["junk", {"serviceCode": "II"}]}]}',
        )));

        $product = $this->callList($this->makeApi($mockClient, $factory))->products[0];

        self::assertNull($product->networkTypeCode);
        self::assertSame('XX', $product->rawNetworkTypeCode);
        self::assertCount(1, $product->breakdown);
        self::assertSame('', $product->breakdown[0]->name);
    }

    public function testProductWithoutRuleGroupsExposesEmptyLists(): void
    {
        $product = $this->listFixture('cz-to-us.json')->products[0];

        self::assertSame([], $product->serviceCodeMutuallyExclusiveGroups);
        self::assertSame([], $product->serviceCodeDependencyRuleGroups);
    }

    public function testEmitsRequiredAndOptionalQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('cz-to-us.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $this->callList($api);

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        self::assertSame('GET', $sent->getMethod());
        $uri = (string) $sent->getUri();
        self::assertStringContainsString('/products?', $uri);
        self::assertStringContainsString('accountNumber=123456789', $uri);
        self::assertStringContainsString('originCountryCode=CZ', $uri);
        self::assertStringContainsString('destinationCountryCode=US', $uri);
        self::assertStringContainsString('weight=5', $uri);
        self::assertStringContainsString('length=30', $uri);
        self::assertStringContainsString('width=20', $uri);
        self::assertStringContainsString('height=15', $uri);
        self::assertStringContainsString('plannedShippingDate=2026-05-10', $uri);
        self::assertStringContainsString('isCustomsDeclarable=true', $uri);
        self::assertStringContainsString('unitOfMeasurement=metric', $uri);
        self::assertStringContainsString('originCityName=Prague', $uri);
        self::assertStringContainsString('destinationCityName=New%20York', $uri);
        self::assertStringContainsString('originPostalCode=14800', $uri);
        self::assertStringContainsString('destinationPostalCode=10001', $uri);
        self::assertStringNotContainsString('requestEstimatedDeliveryDate', $uri);
        self::assertStringNotContainsString('estimatedDeliveryDateType', $uri);
    }

    public function testEmitsEstimatedDeliveryDateQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('cz-to-us.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $api->list(
            account: new AccountNumber('123456789'),
            originCountryCode: new CountryCode('CZ'),
            originCityName: 'Prague',
            destinationCountryCode: new CountryCode('US'),
            destinationCityName: 'New York',
            weight: new Weight(5.0, WeightUnit::KG),
            dimensions: new Dimensions(30.0, 20.0, 15.0, DimensionUnit::CM),
            plannedShippingDate: new DateTimeImmutable('2026-05-10'),
            isCustomsDeclarable: true,
            unitOfMeasurement: UnitSystem::Metric,
            requestEstimatedDeliveryDate: true,
            estimatedDeliveryDateType: EstimatedDeliveryDateTypeCode::QDDF,
        );

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertStringContainsString('requestEstimatedDeliveryDate=true', $uri);
        self::assertStringContainsString('estimatedDeliveryDateType=QDDF', $uri);
    }

    public function testReturnsEmptyResponseWhenProductsKeyMissing(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream('{}')),
        );

        $api = $this->makeApi($mockClient, $factory);
        $result = $this->callList($api);

        self::assertSame([], $result->products);
    }

    public function testHydratesRootWarnings(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream(json_encode([
                'products' => [],
                'warnings' => ['Limited products capabilities', 42, 'Second warning'],
            ], JSON_THROW_ON_ERROR))),
        );

        $result = $this->callList($this->makeApi($mockClient, $factory));

        self::assertSame(['Limited products capabilities', 'Second warning'], $result->warnings);
    }

    public function testWarningsAreEmptyWhenTheKeyIsMissing(): void
    {
        self::assertSame([], $this->listFixture('cz-to-us.json')->warnings);
    }

    private function callList(ProductsApi $api): \Medzuch\DhlExpress\Dto\Product\ProductsResponse
    {
        return $api->list(
            account: new AccountNumber('123456789'),
            originCountryCode: new CountryCode('CZ'),
            originCityName: 'Prague',
            destinationCountryCode: new CountryCode('US'),
            destinationCityName: 'New York',
            weight: new Weight(5.0, WeightUnit::KG),
            dimensions: new Dimensions(30.0, 20.0, 15.0, DimensionUnit::CM),
            plannedShippingDate: new DateTimeImmutable('2026-05-10'),
            isCustomsDeclarable: true,
            unitOfMeasurement: UnitSystem::Metric,
            originPostalCode: new PostalCode('14800'),
            destinationPostalCode: new PostalCode('10001'),
        );
    }

    private function makeApi(MockClient $mockClient, Psr17Factory $factory): ProductsApi
    {
        $config = new ClientConfig(
            environment: ApiEnvironment::Sandbox,
            credentials: new Credentials('user', 'pass'),
        );
        $generator = new class () implements MessageReferenceGenerator {
            public function generate(): MessageReference
            {
                return new MessageReference('11111111-2222-4333-8444-555555555555');
            }
        };
        $builder = new RequestBuilder($factory, $factory, $generator, $config);
        $transport = new HttpTransport($mockClient, new ResponseParser(new DhlErrorMapper()));

        return new ProductsApi($builder, $transport);
    }

    private function listFixture(string $name): \Medzuch\DhlExpress\Dto\Product\ProductsResponse
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream($this->loadFixture($name))),
        );

        return $this->callList($this->makeApi($mockClient, $factory));
    }

    private function loadFixture(string $name): string
    {
        $path = __DIR__ . '/../../Fixtures/products/' . $name;
        $contents = file_get_contents($path);

        if ($contents === false) {
            self::fail("Failed to load fixture: {$path}");
        }

        return $contents;
    }
}
