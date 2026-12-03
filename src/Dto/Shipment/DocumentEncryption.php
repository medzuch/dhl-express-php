<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use InvalidArgumentException;
use Medzuch\DhlExpress\Enum\EncryptionAlgorithm;
use SensitiveParameter;

/**
 * The `encryption` parameters DHL needs to decrypt the
 * `encryptedDocumentImages` of a Create Shipment or Upload Image request.
 *
 * The library only carries these values: the caller encrypts the images
 * and wraps the symmetric key as agreed during DHL's PII onboarding.
 * Validation messages name the field and never echo the key, and the
 * key is marked `#[\SensitiveParameter]` so it is redacted from stack
 * traces. Values with leading or trailing whitespace (e.g. a newline
 * picked up from a file or env var) are rejected rather than sent, since
 * DHL would only answer 7173/7176.
 *
 * @see EncryptedDocumentImage
 */
final readonly class DocumentEncryption
{
    /**
     * @param string $symmetricKey base64-encoded symmetric key used for encryption
     * @param string $keyId        ID of the DHL key pair whose public key was used
     *
     * @throws InvalidArgumentException when the symmetric key or key ID is empty or has
     *                                  leading or trailing whitespace
     */
    public function __construct(
        #[SensitiveParameter]
        public string $symmetricKey,
        public string $keyId,
        public EncryptionAlgorithm $algorithm = EncryptionAlgorithm::Aes256Cbc,
    ) {
        $this->assertPresentAndUnpadded('symmetricKey', $symmetricKey);
        $this->assertPresentAndUnpadded('keyId', $keyId);
    }

    /**
     * Names the field only: the value may be secret.
     *
     * @throws InvalidArgumentException when the value is empty or has leading or trailing whitespace
     */
    private function assertPresentAndUnpadded(string $field, #[SensitiveParameter] string $value): void
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException("DocumentEncryption {$field} must not be empty.");
        }
        if (trim($value) !== $value) {
            throw new InvalidArgumentException("DocumentEncryption {$field} must not have leading or trailing whitespace.");
        }
    }

    /**
     * @return array{algorithm: string, symmetricKey: string, keyId: string}
     */
    public function toArray(): array
    {
        return [
            'algorithm' => $this->algorithm->value,
            'symmetricKey' => $this->symmetricKey,
            'keyId' => $this->keyId,
        ];
    }
}
