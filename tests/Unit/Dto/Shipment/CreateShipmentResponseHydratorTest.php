<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Shipment;

use Medzuch\DhlExpress\Dto\Shipment\CreateShipmentResponseHydrator;
use Medzuch\DhlExpress\Enum\EstimatedDeliveryDateTypeCode;
use Medzuch\DhlExpress\Enum\ServiceCode;
use PHPUnit\Framework\TestCase;

final class CreateShipmentResponseHydratorTest extends TestCase
{
    public function testInvoiceDocumentExposesInvoiceNumber(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture());

        $invoice = $response->documents[2];
        self::assertSame('invoice', $invoice->typeCode);
        self::assertSame('INV-1', $invoice->invoiceNumber);
    }

    public function testDocumentWithoutInvoiceNumberReportsNone(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture());

        self::assertSame('label', $response->documents[0]->typeCode);
        self::assertNull($response->documents[0]->invoiceNumber);
        self::assertNull($response->packages[0]->documents[0]->invoiceNumber);
    }

    public function testFullResponseExposesWarningsUrlsAndDeliveryEstimate(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture('create-shipment-full.json'));

        self::assertSame(['some values provided may be invalid'], $response->warnings);
        self::assertSame(
            'https://express.api.dhl.com/mydhlapi/test/shipments/1234567890/tracking',
            $response->url,
        );
        self::assertSame('https://odd-test.dhl.com/odd-online/CZ/1234567890', $response->onDemandDeliveryURL);
        self::assertNotNull($response->estimatedDeliveryDate);
        self::assertSame('2026-11-03', $response->estimatedDeliveryDate->estimatedDeliveryDate);
        self::assertSame(EstimatedDeliveryDateTypeCode::QDDC, $response->estimatedDeliveryDate->typeCode);
        self::assertSame('QDDC', $response->estimatedDeliveryDate->rawTypeCode);
    }

    public function testResponseWithoutTheNewFieldsReportsThemAsAbsent(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture());

        self::assertSame([], $response->warnings);
        self::assertSame('https://express.api.dhl.com/mydhlapi/test/shipments', $response->url);
        self::assertNull($response->onDemandDeliveryURL);
        self::assertNull($response->estimatedDeliveryDate);
    }

    public function testUnknownDeliveryTypeKeepsTheRawCode(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate([
            'estimatedDeliveryDate' => ['estimatedDeliveryDate' => '2026-11-03', 'estimatedDeliveryType' => 'QDDX'],
        ]);

        self::assertNotNull($response->estimatedDeliveryDate);
        self::assertNull($response->estimatedDeliveryDate->typeCode);
        self::assertSame('QDDX', $response->estimatedDeliveryDate->rawTypeCode);
    }

    public function testChargesExposeCurrencyTotalAndServiceBreakdown(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture('create-shipment-full.json'));

        self::assertCount(1, $response->shipmentCharges);
        $charge = $response->shipmentCharges[0];
        self::assertSame('BILLC', $charge->currencyType);
        self::assertSame('EUR', $charge->priceCurrency);
        self::assertSame(147.5, $charge->price);
        self::assertCount(2, $charge->serviceBreakdown);
        self::assertSame('EXPRESS WORLDWIDE', $charge->serviceBreakdown[0]->name);
        self::assertSame(130.0, $charge->serviceBreakdown[0]->price);
        self::assertSame('P', $charge->serviceBreakdown[0]->typeCode);
        self::assertSame('FUEL SURCHARGE', $charge->serviceBreakdown[1]->name);
        self::assertSame(17.5, $charge->serviceBreakdown[1]->price);
        self::assertSame('FF', $charge->serviceBreakdown[1]->typeCode);
    }

    public function testChargesAreEmptyWhenRateEstimatesWereNotRequested(): void
    {
        self::assertSame([], (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture())->shipmentCharges);
    }

    public function testChargeEntriesWithoutAPriceAreSkipped(): void
    {
        $response = (new CreateShipmentResponseHydrator())->hydrate([
            'shipmentCharges' => [
                'junk',
                ['currencyType' => 'PULCL', 'priceCurrency' => 'EUR'],
                [
                    'currencyType' => 'BILLC',
                    'priceCurrency' => 'EUR',
                    'price' => '10.5',
                    'serviceBreakdown' => ['junk', ['name' => 'NO PRICE'], ['name' => 'EXPRESS', 'price' => 10.5]],
                ],
            ],
        ]);

        self::assertCount(1, $response->shipmentCharges);
        self::assertSame(10.5, $response->shipmentCharges[0]->price);
        self::assertCount(1, $response->shipmentCharges[0]->serviceBreakdown);
        self::assertNull($response->shipmentCharges[0]->serviceBreakdown[0]->typeCode);
    }

    public function testBarcodeInfoExposesContentsAndTrackingNumberBarcodesInOrder(): void
    {
        $barcodes = (new CreateShipmentResponseHydrator())
            ->hydrate($this->loadFixture('create-shipment-full.json'))
            ->barcodeInfo;

        self::assertNotNull($barcodes);
        self::assertSame('MTIzNDU2Nzg5MA==', $barcodes->shipmentIdentificationNumberBarcodeContent);
        self::assertSame('UFJHQlRTUA==', $barcodes->originDestinationServiceTypeBarcodeContent);
        self::assertSame('U0tCVFM4MTEwMQ==', $barcodes->routingBarcodeContent);
        self::assertCount(2, $barcodes->trackingNumberBarcodes);
        self::assertSame(1, $barcodes->trackingNumberBarcodes[0]->referenceNumber);
        self::assertSame('SkQwMTQ2MDAwMDYyODEyMzA3MDE=', $barcodes->trackingNumberBarcodes[0]->trackingNumberBarcodeContent);
        self::assertSame(2, $barcodes->trackingNumberBarcodes[1]->referenceNumber);
        self::assertSame('SkQwMTQ2MDAwMDYyODEyMzA3MDI=', $barcodes->trackingNumberBarcodes[1]->trackingNumberBarcodeContent);
    }

    public function testBarcodeInfoIsAbsentWhenDhlOmitsIt(): void
    {
        self::assertNull((new CreateShipmentResponseHydrator())->hydrate($this->loadFixture())->barcodeInfo);
    }

    public function testTrackingNumberBarcodesWithoutContentAreSkipped(): void
    {
        $barcodes = (new CreateShipmentResponseHydrator())->hydrate([
            'barcodeInfo' => [
                'trackingNumberBarcodes' => ['junk', ['referenceNumber' => 1], ['trackingNumberBarcodeContent' => 'QQ==']],
            ],
        ])->barcodeInfo;

        self::assertNotNull($barcodes);
        self::assertNull($barcodes->routingBarcodeContent);
        self::assertCount(1, $barcodes->trackingNumberBarcodes);
        self::assertNull($barcodes->trackingNumberBarcodes[0]->referenceNumber);
        self::assertSame('QQ==', $barcodes->trackingNumberBarcodes[0]->trackingNumberBarcodeContent);
    }

    public function testShipmentDetailExposesRoutingAndServiceAreas(): void
    {
        $details = (new CreateShipmentResponseHydrator())
            ->hydrate($this->loadFixture('create-shipment-full.json'))
            ->shipmentDetails;

        self::assertCount(1, $details);
        $detail = $details[0];
        self::assertSame('SKBTS81101+48500001', $detail->dhlRoutingCode);
        self::assertSame('2L', $detail->dhlRoutingDataId);
        self::assertNotNull($detail->originServiceArea);
        self::assertSame('PRG', $detail->originServiceArea->code);
        self::assertSame('PRG', $detail->originServiceArea->facilityCode);
        self::assertSame('OUT1', $detail->originServiceArea->outboundSortCode);
        self::assertNotNull($detail->destinationServiceArea);
        self::assertSame('BTS', $detail->destinationServiceArea->code);
        self::assertSame('BTS1', $detail->destinationServiceArea->facilityCode);
        self::assertSame('IN7', $detail->destinationServiceArea->inboundSortCode);
    }

    public function testShipmentDetailExposesCodesWeightAndProduct(): void
    {
        $detail = (new CreateShipmentResponseHydrator())
            ->hydrate($this->loadFixture('create-shipment-full.json'))
            ->shipmentDetails[0];

        self::assertSame(['PLT', 'WY'], $detail->serviceHandlingFeatureCodes);
        self::assertSame(2.0, $detail->volumetricWeight);
        self::assertSame('IMP', $detail->billingCode);
        self::assertSame('WPX', $detail->serviceContentCode);
        self::assertSame('S', $detail->deliveryDateCode);
        self::assertSame('X09', $detail->deliveryTimeCode);
        self::assertSame('EXPRESS WORLDWIDE', $detail->productShortName);
    }

    public function testShipmentDetailExposesValueAddedServices(): void
    {
        $services = (new CreateShipmentResponseHydrator())
            ->hydrate($this->loadFixture('create-shipment-full.json'))
            ->shipmentDetails[0]
            ->valueAddedServices;

        self::assertCount(2, $services);
        self::assertSame(ServiceCode::ShipmentInsuranceII, $services[0]->serviceCode);
        self::assertSame('II', $services[0]->rawServiceCode);
        self::assertSame('INSURANCE', $services[0]->description);
        self::assertSame(ServiceCode::PaperlessTrade, $services[1]->serviceCode);
        self::assertNull($services[1]->description);
    }

    public function testShipmentDetailExposesPickupDetails(): void
    {
        $pickup = (new CreateShipmentResponseHydrator())
            ->hydrate($this->loadFixture('create-shipment-full.json'))
            ->shipmentDetails[0]
            ->pickupDetails;

        self::assertNotNull($pickup);
        self::assertSame('2026-11-01T16:30:00', $pickup->localCutoffDateAndTime);
        self::assertSame('PT30M', $pickup->cutoffTimeOffset);
        self::assertSame('09:00:00', $pickup->pickupEarliest);
        self::assertSame('17:00:00', $pickup->pickupLatest);
        self::assertSame('17:00:00', $pickup->pickupCutoffSameDayOutboundProcessing);
        self::assertSame(2, $pickup->totalTransitDays);
        self::assertSame(0, $pickup->pickupAdditionalDays);
        self::assertSame(0, $pickup->deliveryAdditionalDays);
        self::assertSame(1, $pickup->pickupDayOfWeek);
        self::assertSame(3, $pickup->deliveryDayOfWeek);
    }

    public function testResponseWithoutShipmentDetailsYieldsAnEmptyList(): void
    {
        self::assertSame([], (new CreateShipmentResponseHydrator())->hydrate($this->loadFixture())->shipmentDetails);
    }

    public function testSparseShipmentDetailKeepsUnknownServiceCodesAndSkipsCodelessEntries(): void
    {
        $details = (new CreateShipmentResponseHydrator())->hydrate([
            'shipmentDetails' => [
                'junk',
                [
                    'originServiceArea' => ['facilityCode' => 'PRG'],
                    'valueAddedServices' => ['junk', ['description' => 'no code'], ['serviceCode' => 'ZZZ']],
                ],
            ],
        ])->shipmentDetails;

        self::assertCount(1, $details);
        self::assertNull($details[0]->originServiceArea);
        self::assertNull($details[0]->destinationServiceArea);
        self::assertNull($details[0]->pickupDetails);
        self::assertSame([], $details[0]->serviceHandlingFeatureCodes);
        self::assertCount(1, $details[0]->valueAddedServices);
        self::assertNull($details[0]->valueAddedServices[0]->serviceCode);
        self::assertSame('ZZZ', $details[0]->valueAddedServices[0]->rawServiceCode);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFixture(string $name = 'create-shipment-success.json'): array
    {
        $contents = file_get_contents(__DIR__ . '/../../../Fixtures/shipments/' . $name);
        if ($contents === false) {
            self::fail("Failed to load {$name}");
        }
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
