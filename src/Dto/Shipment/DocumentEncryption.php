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
 * traces.
 *
 * @see EncryptedDocumentImage
 */
final readonly class DocumentEncryption
{
    /**
     * @param string $symmetricKey base64-encoded symmetric key used for encryption
     * @param string $keyId        ID of the DHL key pair whose public key was used
     *
     * @throws InvalidArgumentException when the symmetric key or key ID is empty
     */
    public function __construct(
        #[SensitiveParameter]
        public string $symmetricKey,
        public string $keyId,
        public EncryptionAlgorithm $algorithm = EncryptionAlgorithm::Aes256Cbc,
    ) {
        if (trim($symmetricKey) === '') {
            throw new InvalidArgumentException('DocumentEncryption symmetricKey must not be empty.');
        }
        if (trim($keyId) === '') {
            throw new InvalidArgumentException('DocumentEncryption keyId must not be empty.');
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
