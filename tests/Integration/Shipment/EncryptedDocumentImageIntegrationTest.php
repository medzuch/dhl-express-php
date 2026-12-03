<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Integration\Shipment;

use DateTimeImmutable;
use Medzuch\DhlExpress\Dto\Common\Account;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\UploadImageRequest;
use Medzuch\DhlExpress\Enum\AccountTypeCode;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\Tests\Integration\IntegrationTestCase;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use Medzuch\DhlExpress\ValueObject\TrackingNumber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

/**
 * Uploads one encrypted (PII) document image to an existing sandbox
 * shipment via `PATCH /shipments/{id}/upload-image`.
 *
 * Opt-in: PII uploads only work for accounts DHL has onboarded, and the
 * key material comes from that onboarding, so the test is skipped unless
 * `DHL_PII_ENABLED` and every input below is set:
 *
 * - `DHL_PII_KEY_ID`: the key pair ID DHL issued.
 * - `DHL_PII_AES_KEY`: base64 of the raw 32-byte AES key the test encrypts with.
 * - `DHL_PII_SYMMETRIC_KEY`: that AES key in the form DHL expects as
 *   `encryption.symmetricKey` (protected as agreed during onboarding).
 * - `DHL_PII_SHIPMENT_TRACKING_NUMBER` / `DHL_PII_SHIPMENT_DATE` (Y-m-d) /
 *   `DHL_PII_PRODUCT_CODE`: an existing sandbox shipment to upload to.
 *
 * The encryption happens here, in the test: the library itself only
 * carries the ciphertext. The test assumes AES-256-CBC with OpenSSL's
 * default PKCS#7 padding and a random 16-byte IV, base64-encoding the
 * raw ciphertext. DHL's onboarding guide defines the scheme; if it
 * differs, follow the guide here before reading a 7177 / 7178 as a
 * library bug.
 */
#[Group('integration')]
#[RequiresEnvironmentVariable('DHL_API_KEY')]
#[RequiresEnvironmentVariable('DHL_API_SECRET')]
#[RequiresEnvironmentVariable('DHL_ACCOUNT_NUMBER')]
#[RequiresEnvironmentVariable('DHL_PII_ENABLED')]
#[RequiresEnvironmentVariable('DHL_PII_KEY_ID')]
#[RequiresEnvironmentVariable('DHL_PII_AES_KEY')]
#[RequiresEnvironmentVariable('DHL_PII_SYMMETRIC_KEY')]
#[RequiresEnvironmentVariable('DHL_PII_SHIPMENT_TRACKING_NUMBER')]
#[RequiresEnvironmentVariable('DHL_PII_SHIPMENT_DATE')]
#[RequiresEnvironmentVariable('DHL_PII_PRODUCT_CODE')]
#[RequiresPhpExtension('openssl')]
final class EncryptedDocumentImageIntegrationTest extends IntegrationTestCase
{
    /**
     * Smallest well-formed one-page PDF, with a correct `xref` table and
     * `startxref` (checked with `pdfinfo`). DHL validates the decrypted
     * bytes against `imageFormat` (7179 / 7181), so the sample must pass a
     * strict parser for a failure to point at the request, not the fixture.
     */
    private const SAMPLE_PDF = "%PDF-1.4\n"
        . "1 0 obj\n"
        . "<</Type/Catalog/Pages 2 0 R>>\n"
        . "endobj\n"
        . "2 0 obj\n"
        . "<</Type/Pages/Kids[3 0 R]/Count 1>>\n"
        . "endobj\n"
        . "3 0 obj\n"
        . "<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]>>\n"
        . "endobj\n"
        . "xref\n"
        . "0 4\n"
        . "0000000000 65535 f \n"
        . "0000000009 00000 n \n"
        . "0000000054 00000 n \n"
        . "0000000105 00000 n \n"
        . "trailer\n"
        . "<</Size 4/Root 1 0 R>>\n"
        . "startxref\n"
        . "170\n"
        . "%%EOF\n";

    public function testUploadsOneEncryptedImageToAnExistingShipment(): void
    {
        $client = $this->makeClient();
        $aesKey = base64_decode((string) getenv('DHL_PII_AES_KEY'), true);
        self::assertIsString($aesKey, 'DHL_PII_AES_KEY must be base64');
        self::assertSame(32, strlen($aesKey), 'DHL_PII_AES_KEY must decode to 32 bytes for aes-256-cbc');

        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt(self::SAMPLE_PDF, 'aes-256-cbc', $aesKey, OPENSSL_RAW_DATA, $iv);
        self::assertIsString($ciphertext);

        $client->shipments()->uploadImage(
            new TrackingNumber((string) getenv('DHL_PII_SHIPMENT_TRACKING_NUMBER')),
            new UploadImageRequest(
                originalPlannedShippingDate: new DateTimeImmutable((string) getenv('DHL_PII_SHIPMENT_DATE')),
                accounts: [new Account(AccountTypeCode::Shipper, $this->requireAccountNumber())],
                productCode: (string) getenv('DHL_PII_PRODUCT_CODE'),
                encryptedDocumentImages: [
                    new EncryptedDocumentImage(
                        content: base64_encode($ciphertext),
                        initializationVector: base64_encode($iv),
                        typeCode: EncryptedDocumentImageTypeCode::PAS,
                        imageFormat: DocumentImageFormat::PDF,
                        customerRoleType: CustomerRoleType::Receiver,
                        countryCode: new CountryCode('DE'),
                    ),
                ],
                encryption: new DocumentEncryption(
                    symmetricKey: (string) getenv('DHL_PII_SYMMETRIC_KEY'),
                    keyId: (string) getenv('DHL_PII_KEY_ID'),
                ),
            ),
        );

        // uploadImage() returns nothing; reaching this line means DHL accepted the upload.
        $this->addToAssertionCount(1);
    }
}
