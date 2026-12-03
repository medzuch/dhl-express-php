<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Shipment;

use DateTimeImmutable;
use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\Common\Account;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Dto\Shipment\DocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\UploadImageRequest;
use Medzuch\DhlExpress\Enum\AccountTypeCode;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\DocumentImageTypeCode;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\ValueObject\AccountNumber;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use PHPUnit\Framework\TestCase;

final class UploadImageRequestTest extends TestCase
{
    public function testToArrayProducesExpectedShape(): void
    {
        $request = new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-15'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('123456789'))],
            productCode: 'P',
            documentImages: [
                new DocumentImage(
                    content: base64_encode('fake-pdf-content'),
                    typeCode: DocumentImageTypeCode::INV,
                    imageFormat: DocumentImageFormat::PDF,
                ),
            ],
        );

        $result = $request->toArray();

        self::assertSame('2026-05-15', $result['originalPlannedShippingDate']);
        self::assertSame('P', $result['productCode']);
        self::assertCount(1, $result['accounts']);
        self::assertSame('shipper', $result['accounts'][0]['typeCode']);
        self::assertCount(1, $result['documentImages']);
        self::assertSame('INV', $result['documentImages'][0]['typeCode']);
        self::assertSame('PDF', $result['documentImages'][0]['imageFormat']);
        self::assertSame(base64_encode('fake-pdf-content'), $result['documentImages'][0]['content']);
    }

    public function testDateFormattedAsYmd(): void
    {
        $request = new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-12-31'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('123456789'))],
            productCode: 'P',
            documentImages: [
                new DocumentImage(content: 'abc', typeCode: DocumentImageTypeCode::AWB, imageFormat: DocumentImageFormat::PDF),
            ],
        );

        self::assertSame('2026-12-31', $request->toArray()['originalPlannedShippingDate']);
    }

    public function testPlainOnlyOmitsEncryptedImagesAndEncryption(): void
    {
        $payload = $this->makeRequest(documentImages: [$this->plainImage()])->toArray();

        self::assertCount(1, $payload['documentImages']);
        self::assertArrayNotHasKey('encryptedDocumentImages', $payload);
        self::assertArrayNotHasKey('encryption', $payload);
    }

    public function testEncryptedOnlyOmitsDocumentImages(): void
    {
        $payload = $this->makeRequest(
            encryptedDocumentImages: [$this->encryptedImage(), $this->encryptedImage()],
            encryption: $this->encryption(),
        )->toArray();

        self::assertArrayNotHasKey('documentImages', $payload);
        self::assertIsArray($payload['encryptedDocumentImages']);
        self::assertCount(2, $payload['encryptedDocumentImages']);
        self::assertSame('NID', $payload['encryptedDocumentImages'][0]['typeCode']);
        self::assertSame(
            ['algorithm' => 'aes-256-cbc', 'symmetricKey' => 'c3ltbWV0cmlj', 'keyId' => 'key-1'],
            $payload['encryption'],
        );
    }

    public function testSerializesBothKindsTogether(): void
    {
        $payload = $this->makeRequest(
            documentImages: [$this->plainImage()],
            encryptedDocumentImages: [$this->encryptedImage()],
            encryption: $this->encryption(),
        )->toArray();

        self::assertCount(1, $payload['documentImages']);
        self::assertIsArray($payload['encryptedDocumentImages']);
        self::assertCount(1, $payload['encryptedDocumentImages']);
        self::assertArrayHasKey('encryption', $payload);
    }

    public function testRejectsARequestWithoutImages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one documentImages or encryptedDocumentImages entry');

        $this->makeRequest();
    }

    public function testAcceptsTenEncryptedImages(): void
    {
        $request = $this->makeRequest(
            encryptedDocumentImages: array_fill(0, 10, $this->encryptedImage()),
            encryption: $this->encryption(),
        );

        self::assertCount(10, $request->encryptedDocumentImages);
    }

    public function testRejectsElevenEncryptedImages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('encryptedDocumentImages allows at most 10 images');

        $this->makeRequest(
            encryptedDocumentImages: array_fill(0, 11, $this->encryptedImage()),
            encryption: $this->encryption(),
        );
    }

    public function testRejectsEncryptedImagesWithoutEncryption(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('encryption is required');

        $this->makeRequest(encryptedDocumentImages: [$this->encryptedImage()]);
    }

    public function testRejectsEncryptionWithoutEncryptedImages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('encryptedDocumentImages must contain at least one image');

        $this->makeRequest(documentImages: [$this->plainImage()], encryption: $this->encryption());
    }

    /**
     * @param list<DocumentImage>          $documentImages
     * @param list<EncryptedDocumentImage> $encryptedDocumentImages
     */
    private function makeRequest(
        array $documentImages = [],
        array $encryptedDocumentImages = [],
        ?DocumentEncryption $encryption = null,
    ): UploadImageRequest {
        return new UploadImageRequest(
            originalPlannedShippingDate: new DateTimeImmutable('2026-05-15'),
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('123456789'))],
            productCode: 'P',
            documentImages: $documentImages,
            encryptedDocumentImages: $encryptedDocumentImages,
            encryption: $encryption,
        );
    }

    private function plainImage(): DocumentImage
    {
        return new DocumentImage(content: 'cGRm', typeCode: DocumentImageTypeCode::INV, imageFormat: DocumentImageFormat::PDF);
    }

    private function encryptedImage(): EncryptedDocumentImage
    {
        return new EncryptedDocumentImage(
            content: 'Y2lwaGVydGV4dA==',
            initializationVector: 'aXY=',
            typeCode: EncryptedDocumentImageTypeCode::NID,
            imageFormat: DocumentImageFormat::PNG,
            customerRoleType: CustomerRoleType::Importer,
            countryCode: new CountryCode('PL'),
        );
    }

    private function encryption(): DocumentEncryption
    {
        return new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1');
    }
}
