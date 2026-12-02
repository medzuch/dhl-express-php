<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use Medzuch\DhlExpress\Dto\Common\ServiceArea;
use Medzuch\DhlExpress\Dto\Rate\EstimatedDeliveryDate;
use Medzuch\DhlExpress\Enum\EstimatedDeliveryDateTypeCode;
use Medzuch\DhlExpress\Enum\ServiceCode;
use Medzuch\DhlExpress\Support\HydrationHelper;

/**
 * Hydrates the POST `/shipments` JSON response into the typed
 * {@see CreateShipmentResponse} graph.
 *
 * Stateless instance class (mirrors
 * {@see \Medzuch\DhlExpress\Dto\Rate\RatesResponseHydrator}). Defensive
 * parsing throughout — DHL's response in `validateDataOnly=true` mode
 * leaves several otherwise-required fields empty, so every accessor
 * tolerates absence and falls back to a safe default.
 */
final class CreateShipmentResponseHydrator
{
    /**
     * @param array<string, mixed> $body
     */
    public function hydrate(array $body): CreateShipmentResponse
    {
        $packages = [];
        $rawPackages = $body['packages'] ?? null;
        if (is_array($rawPackages)) {
            foreach ($rawPackages as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                /** @var array<string, mixed> $entry */
                $packages[] = $this->hydratePackage($entry);
            }
        }

        $documents = [];
        $rawDocuments = $body['documents'] ?? null;
        if (is_array($rawDocuments)) {
            foreach ($rawDocuments as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                /** @var array<string, mixed> $entry */
                $documents[] = $this->hydrateDocument($entry);
            }
        }

        return new CreateShipmentResponse(
            shipmentTrackingNumber: HydrationHelper::stringField($body, 'shipmentTrackingNumber'),
            packages: $packages,
            documents: $documents,
            cancelPickupUrl: HydrationHelper::nullableStringField($body, 'cancelPickupUrl'),
            trackingUrl: HydrationHelper::nullableStringField($body, 'trackingUrl'),
            dispatchConfirmationNumber: HydrationHelper::nullableStringField($body, 'dispatchConfirmationNumber'),
            warnings: HydrationHelper::stringList($body['warnings'] ?? null),
            url: HydrationHelper::nullableStringField($body, 'url'),
            onDemandDeliveryURL: HydrationHelper::nullableStringField($body, 'onDemandDeliveryURL'),
            estimatedDeliveryDate: $this->hydrateEstimatedDeliveryDate($body['estimatedDeliveryDate'] ?? null),
            shipmentCharges: $this->hydrateCharges($body['shipmentCharges'] ?? null),
            barcodeInfo: $this->hydrateBarcodeInfo($body['barcodeInfo'] ?? null),
            shipmentDetails: $this->hydrateShipmentDetails($body['shipmentDetails'] ?? null),
        );
    }

    /**
     * @return list<ShipmentDetail>
     */
    private function hydrateShipmentDetails(mixed $rawDetails): array
    {
        if (!is_array($rawDetails)) {
            return [];
        }

        $details = [];
        foreach ($rawDetails as $rawDetail) {
            if (!is_array($rawDetail)) {
                continue;
            }

            /** @var array<string, mixed> $rawDetail */
            $details[] = new ShipmentDetail(
                serviceHandlingFeatureCodes: HydrationHelper::stringList($rawDetail['serviceHandlingFeatureCodes'] ?? null),
                volumetricWeight: HydrationHelper::floatField($rawDetail, 'volumetricWeight'),
                billingCode: HydrationHelper::nullableStringField($rawDetail, 'billingCode'),
                serviceContentCode: HydrationHelper::nullableStringField($rawDetail, 'serviceContentCode'),
                originServiceArea: $this->hydrateServiceArea($rawDetail['originServiceArea'] ?? null),
                destinationServiceArea: $this->hydrateServiceArea($rawDetail['destinationServiceArea'] ?? null),
                dhlRoutingCode: HydrationHelper::nullableStringField($rawDetail, 'dhlRoutingCode'),
                dhlRoutingDataId: HydrationHelper::nullableStringField($rawDetail, 'dhlRoutingDataId'),
                deliveryDateCode: HydrationHelper::nullableStringField($rawDetail, 'deliveryDateCode'),
                deliveryTimeCode: HydrationHelper::nullableStringField($rawDetail, 'deliveryTimeCode'),
                productShortName: HydrationHelper::nullableStringField($rawDetail, 'productShortName'),
                valueAddedServices: $this->hydrateValueAddedServices($rawDetail['valueAddedServices'] ?? null),
                pickupDetails: $this->hydratePickupDetails($rawDetail['pickupDetails'] ?? null),
            );
        }

        return $details;
    }

    /**
     * Origin and destination areas carry their code as `serviceAreaCode`;
     * without it there is nothing to identify the area.
     */
    private function hydrateServiceArea(mixed $raw): ?ServiceArea
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $code = HydrationHelper::stringField($raw, 'serviceAreaCode');
        if ($code === '') {
            return null;
        }

        return new ServiceArea(
            code: $code,
            facilityCode: HydrationHelper::nullableStringField($raw, 'facilityCode'),
            inboundSortCode: HydrationHelper::nullableStringField($raw, 'inboundSortCode'),
            outboundSortCode: HydrationHelper::nullableStringField($raw, 'outboundSortCode'),
        );
    }

    /**
     * @return list<ValueAddedServiceDetail>
     */
    private function hydrateValueAddedServices(mixed $rawServices): array
    {
        if (!is_array($rawServices)) {
            return [];
        }

        $services = [];
        foreach ($rawServices as $rawService) {
            if (!is_array($rawService)) {
                continue;
            }

            /** @var array<string, mixed> $rawService */
            $rawServiceCode = HydrationHelper::stringField($rawService, 'serviceCode');
            if ($rawServiceCode === '') {
                continue;
            }

            $services[] = new ValueAddedServiceDetail(
                serviceCode: ServiceCode::tryFrom($rawServiceCode),
                rawServiceCode: $rawServiceCode,
                description: HydrationHelper::nullableStringField($rawService, 'description'),
            );
        }

        return $services;
    }

    private function hydratePickupDetails(mixed $raw): ?PickupDetails
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new PickupDetails(
            localCutoffDateAndTime: HydrationHelper::nullableStringField($raw, 'localCutoffDateAndTime'),
            cutoffTimeOffset: HydrationHelper::nullableStringField($raw, 'cutoffTimeOffset'),
            pickupEarliest: HydrationHelper::nullableStringField($raw, 'pickupEarliest'),
            pickupLatest: HydrationHelper::nullableStringField($raw, 'pickupLatest'),
            pickupCutoffSameDayOutboundProcessing: HydrationHelper::nullableStringField(
                $raw,
                'pickupCutoffSameDayOutboundProcessing',
            ),
            totalTransitDays: HydrationHelper::intField($raw, 'totalTransitDays'),
            pickupAdditionalDays: HydrationHelper::intField($raw, 'pickupAdditionalDays'),
            deliveryAdditionalDays: HydrationHelper::intField($raw, 'deliveryAdditionalDays'),
            pickupDayOfWeek: HydrationHelper::intField($raw, 'pickupDayOfWeek'),
            deliveryDayOfWeek: HydrationHelper::intField($raw, 'deliveryDayOfWeek'),
        );
    }

    private function hydrateBarcodeInfo(mixed $raw): ?BarcodeInfo
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $barcodes = [];
        $rawBarcodes = $raw['trackingNumberBarcodes'] ?? null;
        if (is_array($rawBarcodes)) {
            foreach ($rawBarcodes as $rawBarcode) {
                if (!is_array($rawBarcode)) {
                    continue;
                }

                /** @var array<string, mixed> $rawBarcode */
                $content = HydrationHelper::stringField($rawBarcode, 'trackingNumberBarcodeContent');
                if ($content === '') {
                    continue;
                }

                $barcodes[] = new TrackingNumberBarcode(
                    trackingNumberBarcodeContent: $content,
                    referenceNumber: HydrationHelper::intField($rawBarcode, 'referenceNumber'),
                );
            }
        }

        return new BarcodeInfo(
            shipmentIdentificationNumberBarcodeContent: HydrationHelper::nullableStringField(
                $raw,
                'shipmentIdentificationNumberBarcodeContent',
            ),
            originDestinationServiceTypeBarcodeContent: HydrationHelper::nullableStringField(
                $raw,
                'originDestinationServiceTypeBarcodeContent',
            ),
            routingBarcodeContent: HydrationHelper::nullableStringField($raw, 'routingBarcodeContent'),
            trackingNumberBarcodes: $barcodes,
        );
    }

    /**
     * A charge or breakdown line without a numeric price is skipped:
     * reporting it as 0 would misstate the cost.
     *
     * @return list<ShipmentCharge>
     */
    private function hydrateCharges(mixed $rawCharges): array
    {
        if (!is_array($rawCharges)) {
            return [];
        }

        $charges = [];
        foreach ($rawCharges as $rawCharge) {
            if (!is_array($rawCharge)) {
                continue;
            }

            /** @var array<string, mixed> $rawCharge */
            $price = HydrationHelper::floatField($rawCharge, 'price');
            if ($price === null) {
                continue;
            }

            $charges[] = new ShipmentCharge(
                currencyType: HydrationHelper::stringField($rawCharge, 'currencyType'),
                priceCurrency: HydrationHelper::stringField($rawCharge, 'priceCurrency'),
                price: $price,
                serviceBreakdown: $this->hydrateChargeBreakdown($rawCharge['serviceBreakdown'] ?? null),
            );
        }

        return $charges;
    }

    /**
     * @return list<ShipmentChargeBreakdown>
     */
    private function hydrateChargeBreakdown(mixed $rawLines): array
    {
        if (!is_array($rawLines)) {
            return [];
        }

        $lines = [];
        foreach ($rawLines as $rawLine) {
            if (!is_array($rawLine)) {
                continue;
            }

            /** @var array<string, mixed> $rawLine */
            $price = HydrationHelper::floatField($rawLine, 'price');
            if ($price === null) {
                continue;
            }

            $lines[] = new ShipmentChargeBreakdown(
                name: HydrationHelper::stringField($rawLine, 'name'),
                price: $price,
                typeCode: HydrationHelper::nullableStringField($rawLine, 'typeCode'),
            );
        }

        return $lines;
    }

    /**
     * Create Shipment names the type `estimatedDeliveryType`; rates call it
     * `typeCode`. Both map onto the same DTO.
     */
    private function hydrateEstimatedDeliveryDate(mixed $raw): ?EstimatedDeliveryDate
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $rawTypeCode = HydrationHelper::stringField($raw, 'estimatedDeliveryType');

        return new EstimatedDeliveryDate(
            typeCode: EstimatedDeliveryDateTypeCode::tryFrom($rawTypeCode),
            rawTypeCode: $rawTypeCode,
            estimatedDeliveryDate: HydrationHelper::stringField($raw, 'estimatedDeliveryDate'),
        );
    }

    /**
     * @param array<string, mixed> $raw
     */
    private function hydratePackage(array $raw): PackageResult
    {
        $documents = [];
        $rawDocuments = $raw['documents'] ?? null;
        if (is_array($rawDocuments)) {
            foreach ($rawDocuments as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                /** @var array<string, mixed> $entry */
                $documents[] = $this->hydrateDocument($entry);
            }
        }

        return new PackageResult(
            trackingNumber: HydrationHelper::stringField($raw, 'trackingNumber'),
            referenceNumber: HydrationHelper::intField($raw, 'referenceNumber'),
            trackingUrl: HydrationHelper::nullableStringField($raw, 'trackingUrl'),
            volumetricWeight: HydrationHelper::floatField($raw, 'volumetricWeight'),
            documents: $documents,
        );
    }

    /**
     * @param array<string, mixed> $raw
     */
    private function hydrateDocument(array $raw): ShipmentDocument
    {
        return new ShipmentDocument(
            imageFormat: HydrationHelper::stringField($raw, 'imageFormat'),
            content: HydrationHelper::stringField($raw, 'content'),
            typeCode: HydrationHelper::stringField($raw, 'typeCode'),
            invoiceNumber: HydrationHelper::nullableStringField($raw, 'invoiceNumber'),
        );
    }

}
