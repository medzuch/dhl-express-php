<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Api;

use Medzuch\DhlExpress\Dto\Common\Dimensions;
use Medzuch\DhlExpress\Dto\Common\Measurement;
use Medzuch\DhlExpress\Dto\ServicePoint\CapacityStatus;
use Medzuch\DhlExpress\Dto\ServicePoint\GeoLocation;
use Medzuch\DhlExpress\Dto\ServicePoint\HolidayPeriod;
use Medzuch\DhlExpress\Dto\ServicePoint\OpeningTime;
use Medzuch\DhlExpress\Dto\ServicePoint\PieceLimitations;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePoint;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointAddress;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointCapabilities;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointContactDetails;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointFindCriteria;
use Medzuch\DhlExpress\Dto\ServicePoint\ServicePointFindResponse;
use Medzuch\DhlExpress\Dto\ServicePoint\ShipmentLimitations;
use Medzuch\DhlExpress\Enum\DayOfWeek;
use Medzuch\DhlExpress\Enum\ServicePointType;
use Medzuch\DhlExpress\Exception\DhlApiException;
use Medzuch\DhlExpress\Exception\DhlNetworkException;
use Medzuch\DhlExpress\Http\HttpTransport;
use Medzuch\DhlExpress\Http\RequestBuilder;
use Medzuch\DhlExpress\Support\HydrationHelper;

/**
 * Service Point lookup endpoint.
 *
 * Targets `GET /servicepoints` to find DHL Express facilities a
 * customer can use as pickup or drop-off points. The spec exposes
 * 30+ query parameters spanning five search modes (address, geo,
 * servicePointID, idf, placeId), capability and capacity filters,
 * weight/dimension constraints, GDPR encoding flags, and SCMS
 * capacity-management hooks.
 *
 * Construct the call via
 * {@see \Medzuch\DhlExpress\Builder\ServicePointFindCriteriaBuilder}:
 * the builder enforces cross-field rules (search-mode mutual
 * exclusivity, weight/weightUom pairing, HH:MM time format, etc.)
 * client-side so callers see a structured
 * {@see \Medzuch\DhlExpress\Exception\InvalidRequestException} rather
 * than a server 400.
 *
 * Hydration covers each point's identity, location, opening hours,
 * capabilities, contact details, limitations, holidays and capacity
 * status; marketing fields (`promotion`, `partner`, `translations`,
 * map settings) are ignored.
 */
final readonly class ServicePointApi
{
    public function __construct(
        private RequestBuilder $requestBuilder,
        private HttpTransport $transport,
    ) {
    }

    /**
     * @throws DhlApiException for DHL-side errors
     * @throws DhlNetworkException for transport-level failures
     */
    public function find(ServicePointFindCriteria $criteria): ServicePointFindResponse
    {
        $request = $this->requestBuilder->build(
            'GET',
            '/servicepoints',
            queryParams: $criteria->toQueryParams(),
        );

        $body = $this->transport->send($request);

        return $this->hydrate($body);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function hydrate(array $body): ServicePointFindResponse
    {
        $rawSearchAddress = $body['searchAddress'] ?? null;
        $searchAddress = is_string($rawSearchAddress) ? $rawSearchAddress : '';

        $servicePoints = [];
        $rawServicePoints = $body['servicePoints'] ?? null;
        if (is_array($rawServicePoints)) {
            foreach ($rawServicePoints as $raw) {
                if (!is_array($raw)) {
                    continue;
                }
                /** @var array<string, mixed> $raw */
                $servicePoints[] = $this->hydrateServicePoint($raw);
            }
        }

        return new ServicePointFindResponse(
            searchAddress: $searchAddress,
            servicePoints: $servicePoints,
        );
    }

    /**
     * @param array<string, mixed> $raw
     */
    private function hydrateServicePoint(array $raw): ServicePoint
    {
        $rawType = HydrationHelper::stringField($raw, 'servicePointType');

        return new ServicePoint(
            facilityId: HydrationHelper::stringField($raw, 'facilityId'),
            serviceAreaCode: HydrationHelper::stringField($raw, 'serviceAreaCode'),
            servicePointName: HydrationHelper::stringField($raw, 'servicePointName'),
            localName: HydrationHelper::stringField($raw, 'localName'),
            servicePointType: ServicePointType::tryFrom($rawType),
            rawServicePointType: $rawType,
            address: $this->hydrateAddress($raw['address'] ?? null),
            geoLocation: $this->hydrateGeoLocation($raw['geoLocation'] ?? null),
            distance: HydrationHelper::stringField($raw, 'distance'),
            shippingCutOffTime: HydrationHelper::stringField($raw, 'shippingCutOffTime'),
            openingHours: $this->hydrateOpeningHours($raw['openingHours'] ?? null),
            capabilities: $this->hydrateCapabilities($raw['servicePointCapabilities'] ?? null),
            contactDetails: $this->hydrateContactDetails($raw['contactDetails'] ?? null),
            shipmentLimitations: $this->hydrateShipmentLimitations($raw['shipmentLimitations'] ?? null),
            pieceLimitations: $this->hydratePieceLimitations($raw['shipmentLimitationsByPiece'] ?? null),
            chargeCode: HydrationHelper::nullableStringField($raw, 'chargeCode'),
            holidayOpenPeriods: $this->hydrateHolidayPeriods($raw['openingHours'] ?? null, 'open'),
            holidayClosedPeriods: $this->hydrateHolidayPeriods($raw['openingHours'] ?? null, 'closed'),
            timeZone: $this->hydrateTimeZone($raw),
            workWeekStart: HydrationHelper::intField($raw, 'workWeekStart'),
            locatedAt: HydrationHelper::nullableStringField($raw, 'locatedAt'),
            capacityStatus: $this->hydrateCapacityStatus($raw['capacityStatus'] ?? null),
        );
    }

    private function hydrateAddress(mixed $raw): ?ServicePointAddress
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new ServicePointAddress(
            addressLine1: HydrationHelper::stringField($raw, 'addressLine1'),
            addressLine2: HydrationHelper::stringField($raw, 'addressLine2'),
            addressLine3: HydrationHelper::stringField($raw, 'addressLine3'),
            city: HydrationHelper::stringField($raw, 'city'),
            zipCode: HydrationHelper::stringField($raw, 'zipCode'),
            state: HydrationHelper::stringField($raw, 'state'),
            country: HydrationHelper::stringField($raw, 'country'),
            countryDivisionCode: HydrationHelper::stringField($raw, 'countryDivisionCode'),
        );
    }

    private function hydrateGeoLocation(mixed $raw): ?GeoLocation
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new GeoLocation(
            latitude: HydrationHelper::floatField($raw, 'latitude'),
            longitude: HydrationHelper::floatField($raw, 'longitude'),
        );
    }

    /**
     * @return list<OpeningTime>
     */
    private function hydrateOpeningHours(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        /** @var array<string, mixed> $raw */
        $rawHours = $raw['openingHours'] ?? null;
        if (!is_array($rawHours)) {
            return [];
        }

        $hours = [];
        foreach ($rawHours as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            /** @var array<string, mixed> $entry */
            $rawDay = HydrationHelper::stringField($entry, 'dayOfWeek');
            $hours[] = new OpeningTime(
                dayOfWeek: DayOfWeek::tryFrom($rawDay),
                rawDayOfWeek: $rawDay,
                openingTime: HydrationHelper::stringField($entry, 'openingTime'),
                closingTime: HydrationHelper::stringField($entry, 'closingTime'),
            );
        }

        return $hours;
    }

    private function hydrateCapabilities(mixed $raw): ?ServicePointCapabilities
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new ServicePointCapabilities(
            shipmentDropOff: HydrationHelper::nullableBoolField($raw, 'shipmentDropOff'),
            shipmentCollection: HydrationHelper::nullableBoolField($raw, 'shipmentCollection'),
            internationalShipping: HydrationHelper::nullableBoolField($raw, 'internationalShipping'),
            domesticShipping: HydrationHelper::nullableBoolField($raw, 'domesticShipping'),
            labelPrinting: HydrationHelper::nullableBoolField($raw, 'labelPrinting'),
            receiverPaid: HydrationHelper::nullableBoolField($raw, 'receiverPaid'),
            payWithCash: HydrationHelper::nullableBoolField($raw, 'payWithCash'),
            payWithCreditCard: HydrationHelper::nullableBoolField($raw, 'payWithCreditCard'),
            payWithCheque: HydrationHelper::nullableBoolField($raw, 'payWithCheque'),
            payWithMobile: HydrationHelper::nullableBoolField($raw, 'payWithMobile'),
            payWithPayPal: HydrationHelper::nullableBoolField($raw, 'payWithPayPal'),
            parkingAvailable: HydrationHelper::nullableBoolField($raw, 'parkingAvailable'),
            disabledAccess: HydrationHelper::nullableBoolField($raw, 'disabledAccess'),
            pieceWeightLimit: HydrationHelper::floatField($raw, 'pieceWeightLimit'),
            pieceWeightLimitUnit: HydrationHelper::nullableStringField($raw, 'pieceWeightLimitUnit'),
            pieceDimensionsLimit: $this->hydratePieceDimensionsLimit($raw['pieceDimensionsLimit'] ?? null),
            pieceDimensionsLimitUnit: HydrationHelper::nullableStringField($raw, 'pieceDimensionsLimitUnit'),
            pieceCountLimit: HydrationHelper::intField($raw, 'pieceCountLimit'),
            capabilityCodes: HydrationHelper::nullableStringField($raw, 'capabilityCodes'),
        );
    }

    /**
     * DHL abbreviates the axes as `l`, `w`, `h`; a partial set is
     * reported as absent.
     */
    private function hydratePieceDimensionsLimit(mixed $raw): ?Dimensions
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $length = HydrationHelper::floatField($raw, 'l');
        $width = HydrationHelper::floatField($raw, 'w');
        $height = HydrationHelper::floatField($raw, 'h');
        if ($length === null || $width === null || $height === null) {
            return null;
        }

        return new Dimensions(length: $length, width: $width, height: $height);
    }

    private function hydrateContactDetails(mixed $raw): ?ServicePointContactDetails
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new ServicePointContactDetails(
            phoneNumber: HydrationHelper::nullableStringField($raw, 'phoneNumber'),
            linkUri: HydrationHelper::nullableStringField($raw, 'linkUri'),
            contactType: HydrationHelper::nullableStringField($raw, 'contactType'),
        );
    }

    private function hydrateShipmentLimitations(mixed $raw): ?ShipmentLimitations
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new ShipmentLimitations(
            maxNumberOfPieces: $this->hydrateMeasurement($raw['maxNumberOfPieces'] ?? null),
            maxShipmentWeight: $this->hydrateMeasurement($raw['maxShipmentWeight'] ?? null),
        );
    }

    private function hydratePieceLimitations(mixed $raw): ?PieceLimitations
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new PieceLimitations(
            pieceSizeLimit1: $this->hydrateMeasurement($raw['pieceSizeLimit1'] ?? null),
            pieceSizeLimit2: $this->hydrateMeasurement($raw['pieceSizeLimit2'] ?? null),
            pieceSizeLimit3: $this->hydrateMeasurement($raw['pieceSizeLimit3'] ?? null),
            maxPieceWeight: $this->hydrateMeasurement($raw['maxPieceWeight'] ?? null),
        );
    }

    /**
     * A limit without a numeric `value` is reported as absent.
     */
    private function hydrateMeasurement(mixed $raw): ?Measurement
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        $value = HydrationHelper::floatField($raw, 'value');
        if ($value === null) {
            return null;
        }

        return new Measurement(value: $value, uom: HydrationHelper::stringField($raw, 'uom'));
    }

    /**
     * Reads `openingHours.holidays.{open|closed}[]`.
     *
     * @return list<HolidayPeriod>
     */
    private function hydrateHolidayPeriods(mixed $rawOpeningHours, string $kind): array
    {
        if (!is_array($rawOpeningHours) || !is_array($rawOpeningHours['holidays'] ?? null)) {
            return [];
        }

        $rawPeriods = $rawOpeningHours['holidays'][$kind] ?? null;
        if (!is_array($rawPeriods)) {
            return [];
        }

        $periods = [];
        foreach ($rawPeriods as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            /** @var array<string, mixed> $entry */
            $periods[] = new HolidayPeriod(
                from: HydrationHelper::nullableStringField($entry, 'from'),
                to: HydrationHelper::nullableStringField($entry, 'to'),
                date: HydrationHelper::nullableStringField($entry, 'date'),
            );
        }

        return $periods;
    }

    /**
     * The 3.4.0 schema types `timeZone` as an untyped object and carries
     * the zone ID in `timeZoneInt.id`; accept `timeZone` as a string or
     * as an object with an `id`, then fall back to `timeZoneInt.id`.
     *
     * @param array<string, mixed> $raw
     */
    private function hydrateTimeZone(array $raw): ?string
    {
        foreach (['timeZone', 'timeZoneInt'] as $key) {
            $value = $raw[$key] ?? null;
            if (is_string($value) && $value !== '') {
                return $value;
            }
            if (is_array($value) && is_string($value['id'] ?? null) && $value['id'] !== '') {
                return $value['id'];
            }
        }

        return null;
    }

    private function hydrateCapacityStatus(mixed $raw): ?CapacityStatus
    {
        if (!is_array($raw)) {
            return null;
        }

        /** @var array<string, mixed> $raw */
        return new CapacityStatus(
            severity: HydrationHelper::nullableStringField($raw, 'sev'),
            description: HydrationHelper::nullableStringField($raw, 'dsc'),
        );
    }
}
