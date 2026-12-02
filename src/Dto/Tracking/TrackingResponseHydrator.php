<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Tracking;

use Medzuch\DhlExpress\Dto\Common\Dimensions;
use Medzuch\DhlExpress\Dto\Common\ServiceArea;
use Medzuch\DhlExpress\Enum\ShipmentReferenceTypeCode;
use Medzuch\DhlExpress\Support\HydrationHelper;

/**
 * Hydrates a tracking response body (`GET /shipments/{id}/tracking`
 * or `GET /tracking`) into one {@see TrackingResponse} per shipment.
 *
 * Stateless instance class (mirrors
 * {@see \Medzuch\DhlExpress\Dto\Shipment\CreateShipmentResponseHydrator}).
 * Defensive throughout: a missing or malformed `shipments` array yields
 * no results, and non-object entries are skipped rather than thrown on.
 */
final class TrackingResponseHydrator
{
    /**
     * @param array<string, mixed> $body
     *
     * @return list<TrackingResponse>
     */
    public function hydrate(array $body): array
    {
        $shipments = $body['shipments'] ?? null;
        if (!is_array($shipments)) {
            return [];
        }

        $results = [];
        foreach ($shipments as $shipment) {
            if (!is_array($shipment)) {
                continue;
            }

            /** @var array<string, mixed> $shipment */
            $results[] = new TrackingResponse(
                shipmentTrackingNumber: HydrationHelper::stringField($shipment, 'shipmentTrackingNumber'),
                status: HydrationHelper::stringField($shipment, 'status'),
                description: HydrationHelper::stringField($shipment, 'description'),
                events: $this->hydrateEvents($shipment['events'] ?? null),
                shipmentTimestamp: HydrationHelper::nullableStringField($shipment, 'shipmentTimestamp'),
                productCode: HydrationHelper::nullableStringField($shipment, 'productCode'),
                shipperDetails: $this->hydrateParty($shipment['shipperDetails'] ?? null),
                receiverDetails: $this->hydrateParty($shipment['receiverDetails'] ?? null),
                totalWeight: HydrationHelper::floatField($shipment, 'totalWeight'),
                unitOfMeasurements: HydrationHelper::nullableStringField($shipment, 'unitOfMeasurements'),
                shipperReferences: $this->hydrateReferences($shipment['shipperReferences'] ?? null),
                numberOfPieces: HydrationHelper::intField($shipment, 'numberOfPieces'),
                estimatedDeliveryDate: HydrationHelper::nullableStringField($shipment, 'estimatedDeliveryDate'),
                childrenShipmentIdentificationNumbers: HydrationHelper::stringList(
                    $shipment['childrenShipmentIdentificationNumbers'] ?? null,
                ),
                controlledAccessDataCodes: HydrationHelper::stringList($shipment['controlledAccessDataCodes'] ?? null),
                pieces: $this->hydratePieces($shipment['pieces'] ?? null),
            );
        }

        return $results;
    }

    /**
     * @return list<TrackedPiece>
     */
    private function hydratePieces(mixed $rawPieces): array
    {
        if (!is_array($rawPieces)) {
            return [];
        }

        $pieces = [];
        foreach ($rawPieces as $rawPiece) {
            if (!is_array($rawPiece)) {
                continue;
            }

            /** @var array<string, mixed> $rawPiece */
            $pieces[] = new TrackedPiece(
                number: HydrationHelper::intField($rawPiece, 'number'),
                typeCode: HydrationHelper::nullableStringField($rawPiece, 'typeCode'),
                shipmentTrackingNumber: HydrationHelper::nullableStringField($rawPiece, 'shipmentTrackingNumber'),
                trackingNumber: HydrationHelper::nullableStringField($rawPiece, 'trackingNumber'),
                description: HydrationHelper::nullableStringField($rawPiece, 'description'),
                weight: HydrationHelper::floatField($rawPiece, 'weight'),
                dimensionalWeight: HydrationHelper::floatField($rawPiece, 'dimensionalWeight'),
                actualWeight: HydrationHelper::floatField($rawPiece, 'actualWeight'),
                dimensions: $this->hydrateDimensions($rawPiece['dimensions'] ?? null),
                actualDimensions: $this->hydrateDimensions($rawPiece['actualDimensions'] ?? null),
                unitOfMeasurements: HydrationHelper::nullableStringField($rawPiece, 'unitOfMeasurements'),
                shipperReferences: $this->hydrateReferences($rawPiece['shipperReferences'] ?? null),
                events: $this->hydrateEvents($rawPiece['events'] ?? null),
            );
        }

        return $pieces;
    }

    /**
     * All three axes must be numeric; a partial set is reported as absent
     * rather than filled with zeros.
     */
    private function hydrateDimensions(mixed $raw): ?Dimensions
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $length = HydrationHelper::floatField($raw, 'length');
        $width = HydrationHelper::floatField($raw, 'width');
        $height = HydrationHelper::floatField($raw, 'height');
        if ($length === null || $width === null || $height === null) {
            return null;
        }

        return new Dimensions(length: $length, width: $width, height: $height);
    }

    private function hydrateParty(mixed $raw): ?TrackingParty
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new TrackingParty(
            name: HydrationHelper::nullableStringField($raw, 'name'),
            postalAddress: $this->hydratePostalAddress($raw['postalAddress'] ?? null),
            serviceAreas: $this->hydrateServiceAreas($raw['serviceArea'] ?? null),
        );
    }

    private function hydratePostalAddress(mixed $raw): ?TrackingPostalAddress
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new TrackingPostalAddress(
            cityName: HydrationHelper::nullableStringField($raw, 'cityName'),
            countyName: HydrationHelper::nullableStringField($raw, 'countyName'),
            postalCode: HydrationHelper::nullableStringField($raw, 'postalCode'),
            provinceCode: HydrationHelper::nullableStringField($raw, 'provinceCode'),
            countryCode: HydrationHelper::nullableStringField($raw, 'countryCode'),
        );
    }

    /**
     * Entries without a `value` are skipped; the type code is mapped with
     * `tryFrom()` so a retired or unknown code never breaks hydration.
     *
     * @return list<TrackingReference>
     */
    private function hydrateReferences(mixed $rawReferences): array
    {
        if (!is_array($rawReferences)) {
            return [];
        }

        $references = [];
        foreach ($rawReferences as $rawReference) {
            if (!is_array($rawReference)) {
                continue;
            }

            /** @var array<string, mixed> $rawReference */
            $value = HydrationHelper::stringField($rawReference, 'value');
            if ($value === '') {
                continue;
            }

            $rawTypeCode = HydrationHelper::nullableStringField($rawReference, 'typeCode');
            $references[] = new TrackingReference(
                value: $value,
                typeCode: $rawTypeCode === null ? null : ShipmentReferenceTypeCode::tryFrom($rawTypeCode),
                rawTypeCode: $rawTypeCode,
            );
        }

        return $references;
    }

    /**
     * @return list<ShipmentEvent>
     */
    private function hydrateEvents(mixed $rawEvents): array
    {
        if (!is_array($rawEvents)) {
            return [];
        }

        $events = [];
        foreach ($rawEvents as $rawEvent) {
            if (!is_array($rawEvent)) {
                continue;
            }

            /** @var array<string, mixed> $rawEvent */
            $events[] = new ShipmentEvent(
                date: HydrationHelper::stringField($rawEvent, 'date'),
                time: HydrationHelper::stringField($rawEvent, 'time'),
                typeCode: HydrationHelper::stringField($rawEvent, 'typeCode'),
                description: HydrationHelper::stringField($rawEvent, 'description'),
                gmtOffset: HydrationHelper::nullableStringField($rawEvent, 'GMTOffset'),
                serviceAreas: $this->hydrateServiceAreas($rawEvent['serviceArea'] ?? null),
                signedBy: HydrationHelper::nullableStringField($rawEvent, 'signedBy'),
            );
        }

        return $events;
    }

    /**
     * Entries without a `code` are skipped: the code is the only field
     * that identifies the area.
     *
     * @return list<ServiceArea>
     */
    private function hydrateServiceAreas(mixed $rawAreas): array
    {
        if (!is_array($rawAreas)) {
            return [];
        }

        $areas = [];
        foreach ($rawAreas as $rawArea) {
            if (!is_array($rawArea)) {
                continue;
            }

            /** @var array<string, mixed> $rawArea */
            $code = HydrationHelper::stringField($rawArea, 'code');
            if ($code === '') {
                continue;
            }

            $areas[] = new ServiceArea(
                code: $code,
                description: HydrationHelper::nullableStringField($rawArea, 'description'),
                facilityCode: HydrationHelper::nullableStringField($rawArea, 'facilityCode'),
                inboundSortCode: HydrationHelper::nullableStringField($rawArea, 'inboundSortCode'),
                outboundSortCode: HydrationHelper::nullableStringField($rawArea, 'outboundSortCode'),
            );
        }

        return $areas;
    }
}
