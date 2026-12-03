<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Shipment;

use DateTimeImmutable;
use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\Common\Account;
use Medzuch\DhlExpress\Dto\Shipment\ContactAddress;
use Medzuch\DhlExpress\Dto\Shipment\Content;
use Medzuch\DhlExpress\Dto\Shipment\CreateShipmentRequest;
use Medzuch\DhlExpress\Dto\Shipment\CustomerDetails;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\Package;
use Medzuch\DhlExpress\Dto\Shipment\Pickup;
use Medzuch\DhlExpress\Enum\AccountTypeCode;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\Enum\Incoterm;
use Medzuch\DhlExpress\Enum\UnitSystem;
use Medzuch\DhlExpress\Enum\WeightUnit;
use Medzuch\DhlExpress\ValueObject\AccountNumber;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use Medzuch\DhlExpress\ValueObject\PhoneNumber;
use Medzuch\DhlExpress\ValueObject\PostalCode;
use Medzuch\DhlExpress\ValueObject\Weight;
use PHPUnit\Framework\TestCase;

/**
 * Encrypted (PII) document images on Create Shipment: serialization and
 * the constructor's images ⇔ encryption check.
 */
final class CreateShipmentRequestTest extends TestCase
{
    public function testOmitsEncryptedImagesAndEncryptionWhenNeitherIsSet(): void
    {
        $payload = $this->makeRequest()->toArray();

        self::assertArrayNotHasKey('encryptedDocumentImages', $payload);
        self::assertArrayNotHasKey('encryption', $payload);
    }

    public function testSerializesEncryptedImagesWithTopLevelEncryption(): void
    {
        $payload = $this->makeRequest(
            encryptedDocumentImages: [$this->makeEncryptedImage()],
            encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'),
        )->toArray();

        self::assertIsArray($payload['encryptedDocumentImages']);
        self::assertCount(1, $payload['encryptedDocumentImages']);
        self::assertSame('PAS', $payload['encryptedDocumentImages'][0]['typeCode']);
        self::assertSame(
            ['algorithm' => 'aes-256-cbc', 'symmetricKey' => 'c3ltbWV0cmlj', 'keyId' => 'key-1'],
            $payload['encryption'],
        );
    }

    public function testAcceptsTenEncryptedImages(): void
    {
        $request = $this->makeRequest(
            encryptedDocumentImages: array_fill(0, 10, $this->makeEncryptedImage()),
            encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'),
        );

        self::assertCount(10, $request->encryptedDocumentImages);
    }

    public function testRejectsElevenEncryptedImages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('encryptedDocumentImages allows at most 10 images');

        $this->makeRequest(
            encryptedDocumentImages: array_fill(0, 11, $this->makeEncryptedImage()),
            encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'),
        );
    }

    public function testRejectsEncryptedImagesWithoutEncryption(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('encryption is required');

        $this->makeRequest(encryptedDocumentImages: [$this->makeEncryptedImage()]);
    }

    public function testRejectsEncryptionWithoutEncryptedImages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('encryptedDocumentImages must contain at least one image');

        $this->makeRequest(encryption: new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'));
    }

    /**
     * @param list<EncryptedDocumentImage> $encryptedDocumentImages
     */
    private function makeRequest(
        array $encryptedDocumentImages = [],
        ?DocumentEncryption $encryption = null,
    ): CreateShipmentRequest {
        return new CreateShipmentRequest(
            plannedShippingDateAndTime: new DateTimeImmutable('2026-06-01T13:00:00+00:00'),
            pickup: new Pickup(false),
            productCode: 'N',
            accounts: [new Account(AccountTypeCode::Shipper, new AccountNumber('123456789'))],
            customerDetails: new CustomerDetails(
                shipperDetails: $this->makeContact('Prague'),
                receiverDetails: $this->makeContact('Brno'),
            ),
            content: new Content(
                packages: [new Package(weight: new Weight(1.0, WeightUnit::KG))],
                isCustomsDeclarable: false,
                description: 'Books',
                incoterm: Incoterm::DAP,
                unitOfMeasurement: UnitSystem::Metric,
            ),
            encryptedDocumentImages: $encryptedDocumentImages,
            encryption: $encryption,
        );
    }

    private function makeEncryptedImage(): EncryptedDocumentImage
    {
        return new EncryptedDocumentImage(
            content: 'Y2lwaGVydGV4dA==',
            initializationVector: 'aXY=',
            typeCode: EncryptedDocumentImageTypeCode::PAS,
            imageFormat: DocumentImageFormat::PDF,
            customerRoleType: CustomerRoleType::Receiver,
            countryCode: new CountryCode('DE'),
        );
    }

    private function makeContact(string $city): ContactAddress
    {
        return new ContactAddress(
            countryCode: new CountryCode('CZ'),
            postalCode: new PostalCode('14800'),
            cityName: $city,
            addressLine1: 'Street 1',
            phone: new PhoneNumber('+420 222 333 444'),
            companyName: 'Co.',
            fullName: 'Name',
        );
    }
}
