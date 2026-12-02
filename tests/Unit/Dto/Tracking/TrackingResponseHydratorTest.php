<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Tracking;

use Medzuch\DhlExpress\Dto\Tracking\TrackingResponse;
use Medzuch\DhlExpress\Dto\Tracking\TrackingResponseHydrator;
use Medzuch\DhlExpress\Enum\ShipmentReferenceTypeCode;
use PHPUnit\Framework\TestCase;

final class TrackingResponseHydratorTest extends TestCase
{
    public function testHydratesShipmentIdentityAndEvents(): void
    {
        $shipments = (new TrackingResponseHydrator())->hydrate($this->loadFixture('single-shipment.json'));

        self::assertCount(1, $shipments);
        self::assertSame('9356579890', $shipments[0]->shipmentTrackingNumber);
        self::assertSame('Success', $shipments[0]->status);
        self::assertSame('BUSHING', $shipments[0]->description);
        self::assertCount(3, $shipments[0]->events);
        self::assertSame('PU', $shipments[0]->events[0]->typeCode);
        self::assertSame('2023-08-09', $shipments[0]->events[0]->date);
        self::assertSame('13:56:21', $shipments[0]->events[0]->time);
        self::assertSame('Shipment picked up', $shipments[0]->events[0]->description);
    }

    public function testBodyWithoutShipmentsYieldsNoResults(): void
    {
        self::assertSame([], (new TrackingResponseHydrator())->hydrate([]));
        self::assertSame([], (new TrackingResponseHydrator())->hydrate(['shipments' => 'oops']));
    }

    public function testSkipsMalformedShipmentAndEventEntries(): void
    {
        $shipments = (new TrackingResponseHydrator())->hydrate([
            'shipments' => [
                'not-a-shipment',
                ['shipmentTrackingNumber' => '1', 'events' => ['not-an-event', ['typeCode' => 'PU']]],
            ],
        ]);

        self::assertCount(1, $shipments);
        self::assertCount(1, $shipments[0]->events);
        self::assertSame('PU', $shipments[0]->events[0]->typeCode);
    }

    public function testEventsExposeGmtOffsetServiceAreasAndSignatory(): void
    {
        $events = $this->hydrateFirst('full-shipment.json')->events;

        self::assertSame('+01:00', $events[0]->gmtOffset);
        self::assertCount(1, $events[0]->serviceAreas);
        self::assertSame('PRG', $events[0]->serviceAreas[0]->code);
        self::assertSame('Prague-CZ', $events[0]->serviceAreas[0]->description);
        self::assertNull($events[0]->signedBy);

        self::assertSame('J. DOE', $events[1]->signedBy);
        self::assertSame('BTS', $events[1]->serviceAreas[0]->code);
    }

    public function testEventsWithoutTheOptionalFieldsReportThemAsAbsent(): void
    {
        $event = $this->hydrateFirst('minimal-shipment.json')->events[0];

        self::assertNull($event->gmtOffset);
        self::assertSame([], $event->serviceAreas);
        self::assertNull($event->signedBy);
    }

    public function testServiceAreaEntriesWithoutACodeAreSkipped(): void
    {
        $shipments = (new TrackingResponseHydrator())->hydrate([
            'shipments' => [[
                'events' => [[
                    'typeCode' => 'PU',
                    'serviceArea' => ['junk', ['description' => 'no code'], ['code' => 'PRG']],
                ]],
            ]],
        ]);

        $areas = $shipments[0]->events[0]->serviceAreas;
        self::assertCount(1, $areas);
        self::assertSame('PRG', $areas[0]->code);
        self::assertNull($areas[0]->description);
    }

    public function testFullShipmentExposesShipmentLevelDetails(): void
    {
        $shipment = $this->hydrateFirst('full-shipment.json');

        self::assertSame('2026-10-28T09:15:00', $shipment->shipmentTimestamp);
        self::assertSame('P', $shipment->productCode);
        self::assertSame(2.5, $shipment->totalWeight);
        self::assertSame('metric', $shipment->unitOfMeasurements);
        self::assertSame(2, $shipment->numberOfPieces);
        self::assertSame('2026-10-30', $shipment->estimatedDeliveryDate);
        self::assertSame(['1234567891'], $shipment->childrenShipmentIdentificationNumbers);
        self::assertSame(['CAD1'], $shipment->controlledAccessDataCodes);
    }

    public function testFullShipmentExposesShipperAndReceiverDetails(): void
    {
        $shipment = $this->hydrateFirst('full-shipment.json');

        self::assertNotNull($shipment->shipperDetails);
        self::assertSame('Medzuch Books s.r.o.', $shipment->shipperDetails->name);
        self::assertNotNull($shipment->shipperDetails->postalAddress);
        self::assertSame('Prague', $shipment->shipperDetails->postalAddress->cityName);
        self::assertSame('Praha 1', $shipment->shipperDetails->postalAddress->countyName);
        self::assertSame('11000', $shipment->shipperDetails->postalAddress->postalCode);
        self::assertSame('PR', $shipment->shipperDetails->postalAddress->provinceCode);
        self::assertSame('CZ', $shipment->shipperDetails->postalAddress->countryCode);
        self::assertSame('OUT1', $shipment->shipperDetails->serviceAreas[0]->outboundSortCode);

        self::assertNotNull($shipment->receiverDetails);
        self::assertSame('Bratislava Reader', $shipment->receiverDetails->name);
        self::assertNotNull($shipment->receiverDetails->postalAddress);
        self::assertNull($shipment->receiverDetails->postalAddress->countyName);
        $area = $shipment->receiverDetails->serviceAreas[0];
        self::assertSame('BTS', $area->code);
        self::assertSame('BTS1', $area->facilityCode);
        self::assertSame('IN7', $area->inboundSortCode);
    }

    public function testShipperReferencesKeepRetiredCodesAsRawStrings(): void
    {
        $references = $this->hydrateFirst('full-shipment.json')->shipperReferences;

        self::assertCount(2, $references);
        self::assertSame('ORDER-1001', $references[0]->value);
        self::assertSame(ShipmentReferenceTypeCode::CU, $references[0]->typeCode);
        self::assertSame('CU', $references[0]->rawTypeCode);

        self::assertSame('LEGACY-42', $references[1]->value);
        self::assertNull($references[1]->typeCode);
        self::assertSame('AAO', $references[1]->rawTypeCode);
    }

    public function testMinimalShipmentReportsOptionalDetailsAsAbsent(): void
    {
        $shipment = $this->hydrateFirst('minimal-shipment.json');

        self::assertSame('1234567890', $shipment->shipmentTrackingNumber);
        self::assertCount(1, $shipment->events);
        self::assertNull($shipment->shipmentTimestamp);
        self::assertNull($shipment->productCode);
        self::assertNull($shipment->shipperDetails);
        self::assertNull($shipment->receiverDetails);
        self::assertNull($shipment->totalWeight);
        self::assertNull($shipment->unitOfMeasurements);
        self::assertSame([], $shipment->shipperReferences);
        self::assertNull($shipment->numberOfPieces);
        self::assertNull($shipment->estimatedDeliveryDate);
        self::assertSame([], $shipment->childrenShipmentIdentificationNumbers);
        self::assertSame([], $shipment->controlledAccessDataCodes);
    }

    public function testReferenceWithoutAValueIsSkippedAndWithoutATypeKeepsNullCodes(): void
    {
        $shipments = (new TrackingResponseHydrator())->hydrate([
            'shipments' => [[
                'shipperReferences' => ['junk', ['typeCode' => 'CU'], ['value' => 'REF-1']],
            ]],
        ]);

        $references = $shipments[0]->shipperReferences;
        self::assertCount(1, $references);
        self::assertSame('REF-1', $references[0]->value);
        self::assertNull($references[0]->typeCode);
        self::assertNull($references[0]->rawTypeCode);
    }

    public function testPieceViewExposesEachPieceWithItsOwnEvents(): void
    {
        $pieces = $this->hydrateFirst('full-shipment.json')->pieces;

        self::assertCount(2, $pieces);
        self::assertSame('JD014600006281230701', $pieces[0]->trackingNumber);
        self::assertCount(1, $pieces[0]->events);
        self::assertSame('PU', $pieces[0]->events[0]->typeCode);
        self::assertSame('+01:00', $pieces[0]->events[0]->gmtOffset);
        self::assertSame('PRG', $pieces[0]->events[0]->serviceAreas[0]->code);

        self::assertSame('JD014600006281230702', $pieces[1]->trackingNumber);
        self::assertCount(2, $pieces[1]->events);
        self::assertSame('J. DOE', $pieces[1]->events[1]->signedBy);
    }

    public function testPieceExposesWeightsDimensionsAndReferences(): void
    {
        $piece = $this->hydrateFirst('full-shipment.json')->pieces[0];

        self::assertSame(1, $piece->number);
        self::assertSame('PIECE', $piece->typeCode);
        self::assertSame('1234567890', $piece->shipmentTrackingNumber);
        self::assertSame('Box of books', $piece->description);
        self::assertSame(1.5, $piece->weight);
        self::assertSame(1.2, $piece->dimensionalWeight);
        self::assertSame(1.4, $piece->actualWeight);
        self::assertSame('metric', $piece->unitOfMeasurements);
        self::assertNotNull($piece->dimensions);
        self::assertSame(30.0, $piece->dimensions->length);
        self::assertSame(20.0, $piece->dimensions->width);
        self::assertSame(10.0, $piece->dimensions->height);
        self::assertNotNull($piece->actualDimensions);
        self::assertSame(31.0, $piece->actualDimensions->length);
        self::assertSame(20.5, $piece->actualDimensions->width);
        self::assertCount(1, $piece->shipperReferences);
        self::assertSame('BOX-1', $piece->shipperReferences[0]->value);
        self::assertSame(ShipmentReferenceTypeCode::CU, $piece->shipperReferences[0]->typeCode);
    }

    public function testPieceWithoutOptionalDetailsReportsThemAsAbsent(): void
    {
        $piece = $this->hydrateFirst('full-shipment.json')->pieces[1];

        self::assertNull($piece->dimensionalWeight);
        self::assertNull($piece->actualWeight);
        self::assertNull($piece->dimensions);
        self::assertNull($piece->actualDimensions);
        self::assertSame([], $piece->shipperReferences);
        self::assertSame([], $this->hydrateFirst('minimal-shipment.json')->pieces);
    }

    public function testDimensionsMissingAnAxisAreReportedAsAbsent(): void
    {
        $shipments = (new TrackingResponseHydrator())->hydrate([
            'shipments' => [[
                'pieces' => ['junk', ['dimensions' => ['length' => 10, 'width' => 5]]],
            ]],
        ]);

        self::assertCount(1, $shipments[0]->pieces);
        self::assertNull($shipments[0]->pieces[0]->dimensions);
        self::assertSame([], $shipments[0]->pieces[0]->events);
    }

    private function hydrateFirst(string $fixture): TrackingResponse
    {
        $shipments = (new TrackingResponseHydrator())->hydrate($this->loadFixture($fixture));
        self::assertCount(1, $shipments);

        return $shipments[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFixture(string $name): array
    {
        $contents = file_get_contents(__DIR__ . '/../../../Fixtures/tracking/' . $name);
        if ($contents === false) {
            self::fail("Failed to load {$name}");
        }
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
