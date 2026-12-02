<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Api;

use Http\Mock\Client as MockClient;
use Medzuch\DhlExpress\Api\ServicePointApi;
use Medzuch\DhlExpress\Auth\Credentials;
use Medzuch\DhlExpress\Builder\ServicePointFindCriteriaBuilder;
use Medzuch\DhlExpress\ClientConfig;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointFindCriteria;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointFindResponse;
use Medzuch\DhlExpress\Enum\ApiEnvironment;
use Medzuch\DhlExpress\Enum\DayOfWeek;
use Medzuch\DhlExpress\Enum\ServicePointType;
use Medzuch\DhlExpress\Exception\DhlErrorMapper;
use Medzuch\DhlExpress\Http\HttpTransport;
use Medzuch\DhlExpress\Http\MessageReferenceGenerator;
use Medzuch\DhlExpress\Http\RequestBuilder;
use Medzuch\DhlExpress\Http\ResponseParser;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use Medzuch\DhlExpress\ValueObject\MessageReference;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class ServicePointApiTest extends TestCase
{
    public function testHydratesServicePointsFromResponse(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('prague.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);

        $result = $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withAddress('Wenceslas Square, Prague', new CountryCode('CZ'))
                ->build(),
        );

        self::assertInstanceOf(ServicePointFindResponse::class, $result);
        self::assertCount(2, $result->servicePoints);

        $first = $result->servicePoints[0];
        self::assertSame('PRG001', $first->facilityId);
        self::assertSame('PRG', $first->serviceAreaCode);
        self::assertSame(ServicePointType::Partner, $first->servicePointType);
        self::assertSame('PARTNER', $first->rawServicePointType);
        self::assertNotNull($first->address);
        self::assertSame('Wenceslas Square 12', $first->address->addressLine1);
        self::assertSame('11000', $first->address->zipCode);
        self::assertNotNull($first->geoLocation);
        self::assertSame(50.0815, $first->geoLocation->latitude);
        self::assertSame(14.4287, $first->geoLocation->longitude);
        self::assertSame('0.4', $first->distance);
        self::assertSame('16:00', $first->shippingCutOffTime);

        self::assertCount(2, $first->openingHours);
        self::assertSame(DayOfWeek::Monday, $first->openingHours[0]->dayOfWeek);
        self::assertSame('09:00', $first->openingHours[0]->openingTime);
        self::assertSame('18:00', $first->openingHours[0]->closingTime);
        self::assertSame(DayOfWeek::Friday, $first->openingHours[1]->dayOfWeek);
    }

    public function testHandlesPartialServicePoint(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('prague.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $result = $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withAddress('Prague', new CountryCode('CZ'))
                ->build(),
        );

        $second = $result->servicePoints[1];
        self::assertSame('PRG002', $second->facilityId);
        self::assertSame(ServicePointType::Station, $second->servicePointType);
        self::assertSame('', $second->localName);
        self::assertSame('', $second->shippingCutOffTime);
        self::assertSame([], $second->openingHours);
    }

    public function testFallsBackForUnknownEnumValues(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream(
                    json_encode([
                        'servicePoints' => [[
                            'facilityId' => 'XXX001',
                            'servicePointType' => 'UNKNOWN_TYPE',
                            'openingHours' => [
                                'openingHours' => [[
                                    'dayOfWeek' => 'WEEKEND',
                                    'openingTime' => '10:00',
                                    'closingTime' => '14:00',
                                ]],
                            ],
                        ]],
                    ], JSON_THROW_ON_ERROR),
                ),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $result = $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withAddress('Prague', new CountryCode('CZ'))
                ->build(),
        );

        $sp = $result->servicePoints[0];
        self::assertNull($sp->servicePointType);
        self::assertSame('UNKNOWN_TYPE', $sp->rawServicePointType);
        self::assertNull($sp->openingHours[0]->dayOfWeek);
        self::assertSame('WEEKEND', $sp->openingHours[0]->rawDayOfWeek);
    }

    public function testFullServicePointExposesCapabilities(): void
    {
        $capabilities = $this->findFixture('full-service-point.json')->servicePoints[0]->capabilities;

        self::assertNotNull($capabilities);
        self::assertTrue($capabilities->shipmentDropOff);
        self::assertTrue($capabilities->shipmentCollection);
        self::assertTrue($capabilities->internationalShipping);
        self::assertFalse($capabilities->domesticShipping);
        self::assertTrue($capabilities->labelPrinting);
        self::assertFalse($capabilities->receiverPaid);
        self::assertTrue($capabilities->payWithCash);
        self::assertTrue($capabilities->payWithCreditCard);
        self::assertFalse($capabilities->payWithCheque);
        self::assertTrue($capabilities->payWithMobile);
        self::assertFalse($capabilities->payWithPayPal);
        self::assertTrue($capabilities->parkingAvailable);
        self::assertFalse($capabilities->disabledAccess);
        self::assertSame(30.0, $capabilities->pieceWeightLimit);
        self::assertSame('KG', $capabilities->pieceWeightLimitUnit);
        self::assertNotNull($capabilities->pieceDimensionsLimit);
        self::assertSame(120.0, $capabilities->pieceDimensionsLimit->length);
        self::assertSame(80.0, $capabilities->pieceDimensionsLimit->width);
        self::assertSame(80.0, $capabilities->pieceDimensionsLimit->height);
        self::assertSame('CM', $capabilities->pieceDimensionsLimitUnit);
        self::assertSame(5, $capabilities->pieceCountLimit);
        self::assertSame('PDO,PCO,PLP', $capabilities->capabilityCodes);
    }

    public function testFullServicePointExposesContactDetailsAndLimitations(): void
    {
        $point = $this->findFixture('full-service-point.json')->servicePoints[0];

        self::assertNotNull($point->contactDetails);
        self::assertSame('+420 220 300 111', $point->contactDetails->phoneNumber);
        self::assertSame('https://locator.dhl.com/PRGXZ1', $point->contactDetails->linkUri);
        self::assertSame('PHONE', $point->contactDetails->contactType);

        self::assertNotNull($point->shipmentLimitations);
        self::assertNotNull($point->shipmentLimitations->maxShipmentWeight);
        self::assertSame(70.0, $point->shipmentLimitations->maxShipmentWeight->value);
        self::assertSame('KG', $point->shipmentLimitations->maxShipmentWeight->uom);
        self::assertNotNull($point->shipmentLimitations->maxNumberOfPieces);
        self::assertSame(5.0, $point->shipmentLimitations->maxNumberOfPieces->value);

        self::assertNotNull($point->pieceLimitations);
        self::assertNotNull($point->pieceLimitations->pieceSizeLimit1);
        self::assertSame(120.0, $point->pieceLimitations->pieceSizeLimit1->value);
        self::assertNotNull($point->pieceLimitations->pieceSizeLimit3);
        self::assertSame('CM', $point->pieceLimitations->pieceSizeLimit3->uom);
        self::assertNotNull($point->pieceLimitations->maxPieceWeight);
        self::assertSame(30.0, $point->pieceLimitations->maxPieceWeight->value);

        self::assertSame('STD', $point->chargeCode);
    }

    public function testFullServicePointExposesScheduleAndStatus(): void
    {
        $point = $this->findFixture('full-service-point.json')->servicePoints[0];

        self::assertCount(1, $point->holidayClosedPeriods);
        self::assertSame('2026-12-24', $point->holidayClosedPeriods[0]->from);
        self::assertSame('2026-12-26', $point->holidayClosedPeriods[0]->to);
        self::assertNull($point->holidayClosedPeriods[0]->date);
        self::assertCount(1, $point->holidayOpenPeriods);
        self::assertSame('2026-12-31', $point->holidayOpenPeriods[0]->date);
        self::assertSame('09:00', $point->holidayOpenPeriods[0]->from);
        self::assertSame('12:00', $point->holidayOpenPeriods[0]->to);

        self::assertSame('Europe/Prague', $point->timeZone);
        self::assertSame(1, $point->workWeekStart);
        self::assertSame('Inside the Florenc bus terminal', $point->locatedAt);
        self::assertNotNull($point->capacityStatus);
        self::assertSame('WARN', $point->capacityStatus->severity);
        self::assertSame('Limited capacity', $point->capacityStatus->description);
    }

    public function testMarketingFieldsAreIgnored(): void
    {
        $result = $this->findFixture('full-service-point.json');

        self::assertCount(1, $result->servicePoints);
        foreach (['promotion', 'partner', 'translations'] as $marketingField) {
            self::assertFalse(property_exists($result->servicePoints[0], $marketingField));
            self::assertFalse(property_exists($result, $marketingField));
        }
    }

    public function testSparseGroupsFallBackToAbsentValues(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream((string) json_encode([
            'servicePoints' => [[
                'facilityId' => 'X',
                'timeZone' => 'Europe/Bratislava',
                'timeZoneInt' => ['id' => 'Europe/Prague'],
                'servicePointCapabilities' => ['pieceDimensionsLimit' => ['l' => 120, 'w' => 80]],
                'shipmentLimitations' => ['maxShipmentWeight' => ['uom' => 'KG']],
                'openingHours' => ['holidays' => ['closed' => ['junk', ['from' => '2026-12-24']]]],
            ]],
        ]))));

        $point = $this->makeApi($mockClient, $factory)->find(
            (new ServicePointFindCriteriaBuilder())->withAddress('Prague', new CountryCode('CZ'))->build(),
        )->servicePoints[0];

        self::assertSame('Europe/Bratislava', $point->timeZone);
        self::assertNotNull($point->capabilities);
        self::assertNull($point->capabilities->pieceDimensionsLimit);
        self::assertNotNull($point->shipmentLimitations);
        self::assertNull($point->shipmentLimitations->maxShipmentWeight);
        self::assertCount(1, $point->holidayClosedPeriods);
        self::assertNull($point->holidayClosedPeriods[0]->to);
        self::assertSame([], $point->holidayOpenPeriods);
    }

    public function testServicePointWithoutTheNewGroupsReportsThemAsAbsent(): void
    {
        $point = $this->findFixture('prague.json')->servicePoints[0];

        self::assertNull($point->capabilities);
        self::assertNull($point->contactDetails);
        self::assertNull($point->shipmentLimitations);
        self::assertNull($point->pieceLimitations);
        self::assertNull($point->chargeCode);
        self::assertSame([], $point->holidayOpenPeriods);
        self::assertSame([], $point->holidayClosedPeriods);
        self::assertNull($point->timeZone);
        self::assertNull($point->workWeekStart);
        self::assertNull($point->locatedAt);
        self::assertNull($point->capacityStatus);
    }

    public function testEmitsExpectedQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('prague.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withAddress('Wenceslas Square, Prague', new CountryCode('CZ'))
                ->withResultLimit(5)
                ->build(),
        );

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertStringContainsString('/servicepoints?', $uri);
        self::assertStringContainsString('countryCode=CZ', $uri);
        self::assertStringContainsString('address=Wenceslas%20Square%2C%20Prague', $uri);
        self::assertStringContainsString('servicePointResults=5', $uri);
    }

    public function testEmitsLatLongQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('prague.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withGeoLocation(50.8467, 4.3499)
                ->withResultLimit(5)
                ->build(),
        );

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertStringContainsString('latitude=50.8467', $uri);
        self::assertStringContainsString('longitude=4.3499', $uri);
    }

    public function testEmitsServicePointIdQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('prague.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withServicePointId('BRU001')
                ->build(),
        );

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertStringContainsString('servicePointID=BRU001', $uri);
    }

    public function testEmitsIdfQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream($this->loadFixture('prague.json')),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        $api->find(
            (new ServicePointFindCriteriaBuilder())
                ->withIdf('ES282291')
                ->build(),
        );

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertStringContainsString('idf=ES282291', $uri);
    }

    public function testEmitsBareUrlWhenCriteriaEmpty(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody(
                $factory->createStream('{"servicePoints":[]}'),
            ),
        );

        $api = $this->makeApi($mockClient, $factory);
        // Directly construct an empty criteria — bypasses the builder
        // (which would reject for missing search mode). This exercises
        // the API/transport path with no query params at all.
        $api->find(new ServicePointFindCriteria());

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertStringEndsWith('/servicepoints', $uri);
    }

    private function makeApi(MockClient $mockClient, Psr17Factory $factory): ServicePointApi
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

        return new ServicePointApi($builder, $transport);
    }

    private function findFixture(string $name): ServicePointFindResponse
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream($this->loadFixture($name))),
        );

        return $this->makeApi($mockClient, $factory)->find(
            (new ServicePointFindCriteriaBuilder())
                ->withAddress('Prague', new CountryCode('CZ'))
                ->build(),
        );
    }

    private function loadFixture(string $name): string
    {
        $path = __DIR__ . '/../../Fixtures/servicepoints/' . $name;
        $contents = file_get_contents($path);

        if ($contents === false) {
            self::fail("Failed to load fixture: {$path}");
        }

        return $contents;
    }
}
