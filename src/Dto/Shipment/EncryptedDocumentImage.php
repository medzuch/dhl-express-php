<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use InvalidArgumentException;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use SensitiveParameter;

/**
 * An encrypted (PII) identity document image, the
 * `encryptedDocumentImages[]` item of Create Shipment and Upload Image.
 *
 * The caller encrypts the image; the library carries the base64
 * ciphertext and initialization vector as given and never encrypts,
 * decrypts or inspects them. There is no client-side size limit because
 * DHL configures it per account (error 7180). Validation messages name
 * the field and never echo the content or IV, and both are marked
 * `#[\SensitiveParameter]` so they are redacted from stack traces.
 * Content or an IV with leading or trailing whitespace is rejected
 * rather than sent, since DHL would only answer 7177/7178.
 *
 * Requires the matching {@see DocumentEncryption} on the same request.
 */
final readonly class EncryptedDocumentImage
{
    private const MIN_DIVISION_CODE_LENGTH = 2;

    private const MAX_DIVISION_CODE_LENGTH = 35;

    /**
     * @param string      $content              base64-encoded encrypted document image
     * @param string      $initializationVector base64-encoded IV used for the encryption
     * @param CountryCode $countryCode          country that issued the document
     * @param string|null $divisionCode         division that issued the document, 2–35 characters
     *
     * @throws InvalidArgumentException when the content or IV is empty or has leading or trailing
     *                                  whitespace, or the division code is not 2–35 characters
     */
    public function __construct(
        #[SensitiveParameter]
        public string $content,
        #[SensitiveParameter]
        public string $initializationVector,
        public EncryptedDocumentImageTypeCode $typeCode,
        public DocumentImageFormat $imageFormat,
        public CustomerRoleType $customerRoleType,
        public CountryCode $countryCode,
        public ?string $divisionCode = null,
    ) {
        $this->assertPresentAndUnpadded('content', $content);
        $this->assertPresentAndUnpadded('initializationVector', $initializationVector);
        if ($divisionCode !== null) {
            $length = strlen($divisionCode);
            if ($length < self::MIN_DIVISION_CODE_LENGTH || $length > self::MAX_DIVISION_CODE_LENGTH) {
                throw new InvalidArgumentException(sprintf(
                    'EncryptedDocumentImage divisionCode must be %d–%d characters; got %d.',
                    self::MIN_DIVISION_CODE_LENGTH,
                    self::MAX_DIVISION_CODE_LENGTH,
                    $length,
                ));
            }
        }
    }

    /**
     * Names the field only: the value is secret.
     *
     * @throws InvalidArgumentException when the value is empty or has leading or trailing whitespace
     */
    private function assertPresentAndUnpadded(string $field, #[SensitiveParameter] string $value): void
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException("EncryptedDocumentImage {$field} must not be empty.");
        }
        if (trim($value) !== $value) {
            throw new InvalidArgumentException("EncryptedDocumentImage {$field} must not have leading or trailing whitespace.");
        }
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        $payload = [
            'typeCode' => $this->typeCode->value,
            'imageFormat' => $this->imageFormat->value,
            'initializationVector' => $this->initializationVector,
            'content' => $this->content,
            'customerRoleType' => $this->customerRoleType->value,
            'countryCode' => $this->countryCode->value,
        ];

        if ($this->divisionCode !== null) {
            $payload['divisionCode'] = $this->divisionCode;
        }

        return $payload;
    }
}
