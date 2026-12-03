<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Api;

use DateTimeImmutable;
use Http\Mock\Client as MockClient;
use Medzuch\DhlExpress\Api\ShipmentApi;
use Medzuch\DhlExpress\Auth\Credentials;
use Medzuch\DhlExpress\ClientConfig;
use Medzuch\DhlExpress\Dto\Common\Account;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Dto\Shipment\DocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\ExportDeclaration;
use Medzuch\DhlExpress\Dto\Shipment\ExportInvoice;
use Medzuch\DhlExpress\Dto\Shipment\ExportLineItem;
use Medzuch\DhlExpress\Dto\Shipment\GetImageRequest;
use Medzuch\DhlExpress\Dto\Shipment\GetImageResponse;
use Medzuch\DhlExpress\Dto\Shipment\LineItemQuantity;
use Medzuch\DhlExpress\Dto\Shipment\LineItemWeight;
use Medzuch\DhlExpress\Dto\Shipment\UploadImageRequest;
use Medzuch\DhlExpress\Dto\Shipment\UploadInvoiceDataRequest;
use Medzuch\DhlExpress\Enum\AccountTypeCode;
use Medzuch\DhlExpress\Enum\ApiEnvironment;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DocumentFunction;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\DocumentImageTypeCode;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\Enum\GetImageDocumentTypeCode;
use Medzuch\DhlExpress\Enum\GetImageEncodingFormat;
use Medzuch\DhlExpress\Enum\Incoterm;
use Medzuch\DhlExpress\Enum\InvoiceFunction;
use Medzuch\DhlExpress\Enum\LineItemQuantityUnit;
use Medzuch\DhlExpress\Enum\UnitSystem;
use Medzuch\DhlExpress\Exception\DhlErrorMapper;
use Medzuch\DhlExpress\Exception\DhlValidationException;
use Medzuch\DhlExpress\Http\HttpTransport;
use Medzuch\DhlExpress\Http\MessageReferenceGenerator;
use Medzuch\DhlExpress\Http\RequestBuilder;
use Medzuch\DhlExpress\Http\ResponseParser;
use Medzuch\DhlExpress\ValueObject\AccountNumber;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use Medzuch\DhlExpress\ValueObject\MessageReference;
use Medzuch\DhlExpress\ValueObject\TrackingNumber;
use Medzuch\DhlExpress\ValueObject\YearMonth;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class ShipmentApiUploadGetTest extends TestCase
{
    public function testUploadImageSendsPatchRequestToCorrectEndpoint(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream('{}')),
        );

        $api = $this->makeApi($mockClient, $factory);

        $api->uploadImage(new TrackingNumber('1234567890'), new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-15'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('123456789'))],
            productCode: 'P',
            documentImages: [
                new DocumentImage(
                    content: base64_encode('fake-pdf'),
                    typeCode: DocumentImageTypeCode::INV,
                    imageFormat: DocumentImageFormat::PDF,
                ),
            ],
        ));

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        self::assertSame('PATCH', $sent->getMethod());
        self::assertStringContainsString('/shipments/1234567890/upload-image', (string) $sent->getUri());
    }

    public function testUploadImageSendsCorrectJsonBody(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream('{}')));

        $api = $this->makeApi($mockClient, $factory);

        $api->uploadImage(new TrackingNumber('AWB123'), new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-20'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('987654321'))],
            productCode: 'N',
            documentImages: [
                new DocumentImage(content: 'data', typeCode: DocumentImageTypeCode::COO, imageFormat: DocumentImageFormat::PDF),
            ],
        ));

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $body = json_decode((string) $sent->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame('2026-05-20', $body['originalPlannedShippingDate']);
        self::assertSame('N', $body['productCode']);
        self::assertSame('COO', $body['documentImages'][0]['typeCode']);
    }

    public function testUploadImageSendsEncryptedOnlyPayload(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream('{}')));

        $this->makeApi($mockClient, $factory)->uploadImage(new TrackingNumber('AWB123'), new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-20'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('987654321'))],
            productCode: 'P',
            encryptedDocumentImages: [$this->makeEncryptedImage()],
            encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'a73689aa-90a7-4af7-8585-f842b68e87e3'),
        ));

        $body = $this->sentJsonBody($mockClient);
        self::assertArrayNotHasKey('documentImages', $body);
        self::assertSame([[
            'typeCode' => 'PAS',
            'imageFormat' => 'PDF',
            'initializationVector' => 'aXY=',
            'content' => 'Y2lwaGVydGV4dA==',
            'customerRoleType' => 'receiver',
            'countryCode' => 'DE',
        ]], $body['encryptedDocumentImages']);
        self::assertSame([
            'algorithm' => 'aes-256-cbc',
            'symmetricKey' => 'c3ltbWV0cmlj',
            'keyId' => 'a73689aa-90a7-4af7-8585-f842b68e87e3',
        ], $body['encryption']);
    }

    public function testUploadImageSendsPlainAndEncryptedImagesTogether(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream('{}')));

        $this->makeApi($mockClient, $factory)->uploadImage(new TrackingNumber('AWB123'), new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-20'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('987654321'))],
            productCode: 'P',
            documentImages: [
                new DocumentImage(content: 'cGRm', typeCode: DocumentImageTypeCode::INV, imageFormat: DocumentImageFormat::PDF),
            ],
            encryptedDocumentImages: [$this->makeEncryptedImage()],
            encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'),
        ));

        $body = $this->sentJsonBody($mockClient);
        self::assertSame([['content' => 'cGRm', 'typeCode' => 'INV', 'imageFormat' => 'PDF']], $body['documentImages']);
        self::assertIsArray($body['encryptedDocumentImages']);
        self::assertCount(1, $body['encryptedDocumentImages']);
        self::assertIsArray($body['encryption']);
        self::assertSame('key-1', $body['encryption']['keyId']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function piiRejections(): iterable
    {
        yield 'account not onboarded' => [
            '7172',
            '7172: Upload PII document image is not allowed for your username. Please contact your DHL Express representative',
        ];
        yield 'content too large' => [
            '7180',
            '7180: Encrypted document image data #/encryptedDocumentImages/0/content cannot exceed 10 MB. Please check the Document image size and retry.',
        ];
    }

    #[DataProvider('piiRejections')]
    public function testPiiRejectionExposesTheDhlErrorCode(string $code, string $detail): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        // DHL's real error shape: `status` repeats the HTTP status, the code prefixes `detail`.
        $mockClient->addResponse($factory->createResponse(422)->withBody($factory->createStream(json_encode([
            'instance' => '/expressapi/shipments/AWB123/upload-image',
            'detail' => $detail,
            'title' => 'Unprocessable Entity',
            'message' => 'Unprocessable Entity',
            'status' => '422',
        ], JSON_THROW_ON_ERROR))));

        try {
            $this->makeApi($mockClient, $factory)->uploadImage(new TrackingNumber('AWB123'), $this->makeEncryptedUpload());
            self::fail('Expected DhlValidationException');
        } catch (DhlValidationException $e) {
            self::assertSame($code, $e->dhlErrorCode);
            self::assertSame(422, $e->httpStatus);
        }
    }

    public function testTwelveMegabyteEncryptedImageIsSentWithoutAClientSideLimit(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream('{}')));
        $content = str_repeat('A', 12 * 1024 * 1024);

        $this->makeApi($mockClient, $factory)->uploadImage(
            new TrackingNumber('AWB123'),
            $this->makeEncryptedUpload($content),
        );

        $body = $this->sentJsonBody($mockClient);
        self::assertIsArray($body['encryptedDocumentImages']);
        self::assertIsArray($body['encryptedDocumentImages'][0]);
        $sentContent = $body['encryptedDocumentImages'][0]['content'];
        self::assertIsString($sentContent);
        // Length and prefix only: a failing assertSame would diff 12 MB.
        self::assertSame(12 * 1024 * 1024, strlen($sentContent));
        self::assertStringStartsWith('AAAAAAAA', $sentContent);
    }

    public function testUploadInvoiceDataSendsPatchRequestToCorrectEndpoint(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream('{}')));

        $api = $this->makeApi($mockClient, $factory);

        $api->uploadInvoiceData(new TrackingNumber('1234567890'), $this->makeUploadInvoiceDataRequest());

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        self::assertSame('PATCH', $sent->getMethod());
        self::assertStringContainsString('/shipments/1234567890/upload-invoice-data', (string) $sent->getUri());
    }

    public function testUploadInvoiceDataSendsCorrectJsonBody(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($factory->createResponse(200)->withBody($factory->createStream('{}')));

        $api = $this->makeApi($mockClient, $factory);

        $api->uploadInvoiceData(new TrackingNumber('AWB456'), $this->makeUploadInvoiceDataRequest());

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $body = json_decode((string) $sent->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertArrayHasKey('content', $body);
        self::assertSame('EUR', $body['content']['currency']);
        self::assertSame('metric', $body['content']['unitOfMeasurement']);
        self::assertCount(1, $body['content']['exportDeclaration']);
        self::assertSame('DAP', $body['content']['exportDeclaration'][0]['incoterm']);
        self::assertSame('INV-001', $body['content']['exportDeclaration'][0]['invoice']['number']);
    }

    public function testGetImageSendsGetRequestToCorrectEndpoint(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream($this->loadFixture('get_image_response.json'))),
        );

        $api = $this->makeApi($mockClient, $factory);

        $response = $api->getImage(new TrackingNumber('1234567890'), new GetImageRequest(
            typeCodes: [GetImageDocumentTypeCode::Waybill],
            pickupYearAndMonth: new YearMonth('2026-05'),
            shipperAccountNumber: new AccountNumber('123456789'),
        ));

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        self::assertSame('GET', $sent->getMethod());
        self::assertStringContainsString('/shipments/1234567890/get-image', $uri);
        self::assertStringContainsString('shipperAccountNumber=123456789', $uri);
        self::assertStringContainsString('typeCode=waybill', $uri);
        self::assertStringContainsString('pickupYearAndMonth=2026-05', $uri);

        self::assertInstanceOf(GetImageResponse::class, $response);
        self::assertCount(1, $response->documents);
        self::assertSame('1234567890', $response->documents[0]->shipmentTrackingNumber);
        self::assertSame('waybill', $response->documents[0]->typeCode);
        self::assertSame(DocumentFunction::Export, $response->documents[0]->function);
    }

    public function testGetImageSerializesTypeCodesAsRepeatedTypeCodeParam(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)->withBody($factory->createStream($this->loadFixture('get_image_response.json'))),
        );

        $api = $this->makeApi($mockClient, $factory);

        $api->getImage(new TrackingNumber('1234567890'), new GetImageRequest(
            typeCodes: [GetImageDocumentTypeCode::Waybill, GetImageDocumentTypeCode::CommercialInvoice],
            pickupYearAndMonth: new YearMonth('2026-05'),
            shipperAccountNumber: new AccountNumber('123456789'),
        ));

        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $uri = (string) $sent->getUri();
        // DHL expects repeated `typeCode` (singular) params, not `typeCodes`.
        self::assertStringContainsString('typeCode=waybill', $uri);
        self::assertStringContainsString('typeCode=commercial-invoice', $uri);
        self::assertStringNotContainsString('typeCodes', $uri);
    }

    public function testGetImageRequestSerializesOptionalParams(): void
    {
        $request = new GetImageRequest(
            typeCodes: [GetImageDocumentTypeCode::Waybill],
            pickupYearAndMonth: new YearMonth('2026-05'),
            shipperAccountNumber: new AccountNumber('123456789'),
            encodingFormat: GetImageEncodingFormat::Pdf,
            allInOnePDF: true,
            compressedPackage: false,
        );

        $params = $request->toQueryParams();

        self::assertSame(['waybill'], $params['typeCode']);
        self::assertSame('2026-05', $params['pickupYearAndMonth']);
        self::assertSame('pdf', $params['encodingFormat']);
        self::assertSame('true', $params['allInOnePDF']);
        self::assertSame('false', $params['compressedPackage']);
    }

    public function testGetImageRequestRequiresAtLeastOneAccountNumber(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('shipperAccountNumber or payerAccountNumber');

        new GetImageRequest(
            typeCodes: [GetImageDocumentTypeCode::Waybill],
            pickupYearAndMonth: new YearMonth('2026-05'),
        );
    }

    public function testGetImageRequestRequiresAtLeastOneTypeCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one typeCode');

        new GetImageRequest(
            // @phpstan-ignore argument.type
            typeCodes: [],
            pickupYearAndMonth: new YearMonth('2026-05'),
            shipperAccountNumber: new AccountNumber('123456789'),
        );
    }

    private function makeUploadInvoiceDataRequest(): UploadInvoiceDataRequest
    {
        return new UploadInvoiceDataRequest(
            exportDeclarations: [
                new ExportDeclaration(
                    invoice: new ExportInvoice(
                        number: 'INV-001',
                        date: new DateTimeImmutable('2026-05-01'),
                        function: InvoiceFunction::Export,
                    ),
                    incoterm: Incoterm::DAP,
                    lineItems: [
                        new ExportLineItem(
                            number: 1,
                            description: 'Product',
                            price: 100.00,
                            quantity: new LineItemQuantity(1, LineItemQuantityUnit::PCS),
                            manufacturerCountry: 'CZ',
                            weight: new LineItemWeight(netValue: 1.0, grossValue: 1.2),
                        ),
                    ],
                ),
            ],
            currency: 'EUR',
            unitOfMeasurement: UnitSystem::Metric,
        );
    }

    private function makeEncryptedUpload(string $content = 'Y2lwaGVydGV4dA=='): UploadImageRequest
    {
        return new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-20'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('987654321'))],
            productCode: 'P',
            encryptedDocumentImages: [$this->makeEncryptedImage($content)],
            encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'),
        );
    }

    private function makeEncryptedImage(string $content = 'Y2lwaGVydGV4dA=='): EncryptedDocumentImage
    {
        return new EncryptedDocumentImage(
            content: $content,
            initializationVector: 'aXY=',
            typeCode: EncryptedDocumentImageTypeCode::PAS,
            imageFormat: DocumentImageFormat::PDF,
            customerRoleType: CustomerRoleType::Receiver,
            countryCode: new CountryCode('DE'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function sentJsonBody(MockClient $mockClient): array
    {
        $sent = $mockClient->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $sent);
        $body = json_decode((string) $sent->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        /** @var array<string, mixed> $body */
        return $body;
    }

    private function makeApi(MockClient $mockClient, Psr17Factory $factory): ShipmentApi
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

        return new ShipmentApi($builder, $transport);
    }

    private function loadFixture(string $name): string
    {
        $path = __DIR__ . '/../../Fixtures/shipments/' . $name;
        $contents = file_get_contents($path);

        if ($contents === false) {
            self::fail("Failed to load fixture: {$path}");
        }

        return $contents;
    }
}
