<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Integration\Tracking;

use Medzuch\DhlExpress\Dto\Tracking\TrackingResponse;
use Medzuch\DhlExpress\Enum\TrackingLevelOfDetail;
use Medzuch\DhlExpress\Exception\DhlNotFoundException;
use Medzuch\DhlExpress\Tests\Integration\IntegrationTestCase;
use Medzuch\DhlExpress\ValueObject\TrackingNumber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;

/**
 * Hits the real DHL Express sandbox at express.api.dhl.com/mydhlapi/test.
 *
 * The test waybill numbers used here are the ones DHL publishes for
 * sandbox use; if DHL ever rotates them this test will start failing
 * with a DhlNotFoundException, at which point the constants below
 * need updating.
 */
#[Group('integration')]
#[RequiresEnvironmentVariable('DHL_API_KEY')]
#[RequiresEnvironmentVariable('DHL_API_SECRET')]
final class TrackingApiIntegrationTest extends IntegrationTestCase
{
    private const KNOWN_TEST_WAYBILL = '9356579890';

    private const SECOND_KNOWN_TEST_WAYBILL = '4818240420';

    private const UNKNOWN_WAYBILL = '0000000000';

    public function testFetchesTrackingDetailsForKnownSandboxWaybill(): void
    {
        $client = $this->makeClient();

        $response = $client->tracking()->getByTrackingNumber(
            new TrackingNumber(self::KNOWN_TEST_WAYBILL),
        );

        self::assertInstanceOf(TrackingResponse::class, $response);
        self::assertSame(self::KNOWN_TEST_WAYBILL, $response->shipmentTrackingNumber);
        self::assertNotSame('', $response->status);
    }

    public function testHydratesShipmentDetailsPiecesAndEventOffsets(): void
    {
        $client = $this->makeClient();

        $response = $client->tracking()->getByTrackingNumber(
            new TrackingNumber(self::KNOWN_TEST_WAYBILL),
            levelOfDetail: TrackingLevelOfDetail::All,
            requestGMTOffsetPerEvent: true,
        );

        self::assertNotNull($response->productCode);
        self::assertNotNull($response->shipmentTimestamp);
        self::assertNotNull($response->totalWeight);
        self::assertGreaterThan(0.0, $response->totalWeight);
        self::assertNotNull($response->unitOfMeasurements);
        self::assertNotNull($response->shipperDetails);
        self::assertNotNull($response->receiverDetails);

        self::assertNotSame([], $response->events);
        foreach ($response->events as $event) {
            self::assertNotNull($event->gmtOffset, 'requestGMTOffsetPerEvent should give every event an offset');
            self::assertMatchesRegularExpression('/^[+-]\d{2}:\d{2}$/', $event->gmtOffset);
        }
        self::assertNotSame([], $response->events[0]->serviceAreas);

        self::assertNotSame([], $response->pieces, 'levelOfDetail=all should return pieces');
        foreach ($response->pieces as $piece) {
            self::assertNotNull($piece->trackingNumber);
            self::assertNotSame([], $piece->events);
        }
    }

    public function testRaisesNotFoundForUnknownWaybill(): void
    {
        $client = $this->makeClient();

        $this->expectException(DhlNotFoundException::class);

        $client->tracking()->getByTrackingNumber(
            new TrackingNumber(self::UNKNOWN_WAYBILL),
        );
    }

    public function testGetManyReturnsOneEntryPerSandboxWaybill(): void
    {
        $client = $this->makeClient();

        $responses = $client->tracking()->getMany([
            new TrackingNumber(self::KNOWN_TEST_WAYBILL),
            new TrackingNumber(self::SECOND_KNOWN_TEST_WAYBILL),
        ]);

        self::assertGreaterThanOrEqual(2, count($responses));
        $trackingNumbers = array_map(static fn (TrackingResponse $r): string => $r->shipmentTrackingNumber, $responses);
        self::assertContains(self::KNOWN_TEST_WAYBILL, $trackingNumbers);
        self::assertContains(self::SECOND_KNOWN_TEST_WAYBILL, $trackingNumbers);
    }
}
