<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Api;

use Medzuch\DhlExpress\Dto\Shipment\AddPieceRequest;
use Medzuch\DhlExpress\Dto\Shipment\CreateShipmentRequest;
use Medzuch\DhlExpress\Dto\Shipment\CreateShipmentResponse;
use Medzuch\DhlExpress\Dto\Shipment\CreateShipmentResponseHydrator;
use Medzuch\DhlExpress\Dto\Shipment\GetImageRequest;
use Medzuch\DhlExpress\Dto\Shipment\GetImageResponse;
use Medzuch\DhlExpress\Dto\Shipment\GetImageResponseHydrator;
use Medzuch\DhlExpress\Dto\Shipment\UploadImageRequest;
use Medzuch\DhlExpress\Dto\Shipment\UploadInvoiceDataRequest;
use Medzuch\DhlExpress\Exception\DhlApiException;
use Medzuch\DhlExpress\Exception\DhlNetworkException;
use Medzuch\DhlExpress\Http\HttpTransport;
use Medzuch\DhlExpress\Http\RequestBuilder;
use Medzuch\DhlExpress\ValueObject\TrackingNumber;

/**
 * Covers `POST /shipments`, `PATCH /shipments/{id}/upload-image`,
 * `PATCH /shipments/{id}/upload-invoice-data`,
 * `GET /shipments/{id}/get-image`, and
 * `PATCH /shipments/{id}/add-piece`.
 */
final readonly class ShipmentApi
{
    public function __construct(
        private RequestBuilder $requestBuilder,
        private HttpTransport $transport,
        private CreateShipmentResponseHydrator $hydrator = new CreateShipmentResponseHydrator(),
        private GetImageResponseHydrator $imageHydrator = new GetImageResponseHydrator(),
    ) {
    }

    /**
     * Create a shipment via `POST /shipments`.
     *
     * Pass `validateDataOnly=true` to ask DHL to validate the request
     * without actually creating a shipment. Useful for integration
     * tests against the sandbox so the suite doesn't accumulate real
     * shipments.
     *
     * `strictValidation` enables strict address validation against the
     * DHL reference database. `bypassPLTError` lets a PLT (Paperless
     * Trade) shipment proceed even when DHL's document-image checks
     * fail. `bypassLabelfreeError` (3.4.0) lets a shipment proceed when
     * DHL's labelfree checks fail; DHL ignores it unless the `PZ`
     * service is requested (warning 7981). All three default to DHL's
     * server-side defaults when null.
     *
     * @throws \InvalidArgumentException when both `bypassLabelfreeError` and
     *                                   `bypassPLTError` are true (DHL rejects
     *                                   that combination with error 7183)
     * @throws DhlApiException     for DHL-side errors
     * @throws DhlNetworkException for transport-level failures
     */
    public function create(
        CreateShipmentRequest $request,
        bool $validateDataOnly = false,
        ?bool $strictValidation = null,
        ?bool $bypassPLTError = null,
        ?bool $bypassLabelfreeError = null,
    ): CreateShipmentResponse {
        if ($bypassLabelfreeError === true && $bypassPLTError === true) {
            throw new \InvalidArgumentException(
                'bypassLabelfreeError and bypassPLTError cannot both be true (DHL error 7183).',
            );
        }

        $queryParams = [];
        if ($validateDataOnly) {
            $queryParams['validateDataOnly'] = 'true';
        }
        if ($strictValidation !== null) {
            $queryParams['strictValidation'] = $strictValidation ? 'true' : 'false';
        }
        if ($bypassPLTError !== null) {
            $queryParams['bypassPLTError'] = $bypassPLTError ? 'true' : 'false';
        }
        if ($bypassLabelfreeError !== null) {
            $queryParams['bypassLabelfreeError'] = $bypassLabelfreeError ? 'true' : 'false';
        }

        $httpRequest = $this->requestBuilder->build(
            'POST',
            '/shipments',
            queryParams: $queryParams === [] ? null : $queryParams,
            jsonBody: $request->toArray(),
        );

        $body = $this->transport->send($httpRequest);

        return $this->hydrator->hydrate($body);
    }

    /**
     * Upload Paperless Trade (PLT) document images, encrypted (PII)
     * identity document images, or both, to an existing shipment.
     *
     * `PATCH /shipments/{shipmentTrackingNumber}/upload-image`
     *
     * @throws DhlApiException     for DHL-side errors
     * @throws DhlNetworkException for transport-level failures
     */
    public function uploadImage(TrackingNumber $shipmentTrackingNumber, UploadImageRequest $request): void
    {
        $httpRequest = $this->requestBuilder->build(
            'PATCH',
            "/shipments/{$shipmentTrackingNumber}/upload-image",
            jsonBody: $request->toArray(),
        );

        $this->transport->send($httpRequest);
    }

    /**
     * Upload structured customs invoice data to an existing shipment.
     *
     * `PATCH /shipments/{shipmentTrackingNumber}/upload-invoice-data`
     *
     * @throws DhlApiException     for DHL-side errors
     * @throws DhlNetworkException for transport-level failures
     */
    public function uploadInvoiceData(TrackingNumber $shipmentTrackingNumber, UploadInvoiceDataRequest $request): void
    {
        $httpRequest = $this->requestBuilder->build(
            'PATCH',
            "/shipments/{$shipmentTrackingNumber}/upload-invoice-data",
            jsonBody: $request->toArray(),
        );

        $this->transport->send($httpRequest);
    }

    /**
     * Add extra pieces to a previously created shipment via
     * `PATCH /shipments/{shipmentTrackingNumber}/add-piece`.
     *
     * Returns void — the 200 response has no meaningful body.
     *
     * @throws DhlApiException     for DHL-side errors
     * @throws DhlNetworkException for transport-level failures
     */
    public function addPiece(TrackingNumber $shipmentTrackingNumber, AddPieceRequest $request): void
    {
        $httpRequest = $this->requestBuilder->build(
            'PATCH',
            "/shipments/{$shipmentTrackingNumber}/add-piece",
            jsonBody: $request->toArray(),
        );

        $this->transport->send($httpRequest);
    }

    /**
     * Retrieve document images from an existing shipment.
     *
     * `GET /shipments/{shipmentTrackingNumber}/get-image`
     *
     * @throws DhlApiException     for DHL-side errors
     * @throws DhlNetworkException for transport-level failures
     */
    public function getImage(TrackingNumber $shipmentTrackingNumber, GetImageRequest $request): GetImageResponse
    {
        $httpRequest = $this->requestBuilder->build(
            'GET',
            "/shipments/{$shipmentTrackingNumber}/get-image",
            queryParams: $request->toQueryParams(),
        );

        $body = $this->transport->send($httpRequest);

        return $this->imageHydrator->hydrate($body);
    }
}
