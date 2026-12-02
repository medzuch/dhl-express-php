<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Shipment;

use DateTimeImmutable;
use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\Common\Account;

/**
 * Request body for `PATCH /shipments/{id}/upload-image`.
 *
 * Uploads base64-encoded customs document images (Paperless Trade / PLT
 * flow), encrypted (PII) identity document images, or both, to an
 * existing shipment. Encrypted images require the matching
 * {@see DocumentEncryption}, and vice versa.
 */
final readonly class UploadImageRequest
{
    /** Schema maximum of `encryptedDocumentImages`. */
    private const MAX_ENCRYPTED_DOCUMENT_IMAGES = 10;

    /**
     * @param list<Account>                 $accounts
     * @param list<DocumentImage>           $documentImages
     * @param list<EncryptedDocumentImage>  $encryptedDocumentImages max 10 per spec
     *
     * @throws InvalidArgumentException when there are no images, more than 10 encrypted
     *                                  images, or encrypted images and encryption are not
     *                                  both present or both absent
     */
    public function __construct(
        public DateTimeImmutable $originalPlannedShippingDate,
        public array $accounts,
        public string $productCode,
        public array $documentImages = [],
        public array $encryptedDocumentImages = [],
        public ?DocumentEncryption $encryption = null,
    ) {
        if ($documentImages === [] && $encryptedDocumentImages === []) {
            throw new InvalidArgumentException(
                'UploadImageRequest needs at least one documentImages or encryptedDocumentImages entry.',
            );
        }
        if (count($encryptedDocumentImages) > self::MAX_ENCRYPTED_DOCUMENT_IMAGES) {
            throw new InvalidArgumentException(sprintf(
                'encryptedDocumentImages allows at most %d images; got %d.',
                self::MAX_ENCRYPTED_DOCUMENT_IMAGES,
                count($encryptedDocumentImages),
            ));
        }
        if ($encryptedDocumentImages !== [] && $encryption === null) {
            throw new InvalidArgumentException('encryption is required when encryptedDocumentImages are present.');
        }
        if ($encryption !== null && $encryptedDocumentImages === []) {
            throw new InvalidArgumentException('encryptedDocumentImages must contain at least one image when encryption is set.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'originalPlannedShippingDate' => $this->originalPlannedShippingDate->format('Y-m-d'),
            'accounts' => array_map(
                static fn (Account $account): array => $account->toArray(),
                $this->accounts,
            ),
            'productCode' => $this->productCode,
        ];

        if ($this->documentImages !== []) {
            $payload['documentImages'] = array_map(
                static fn (DocumentImage $image): array => $image->toArray(),
                $this->documentImages,
            );
        }
        if ($this->encryptedDocumentImages !== [] && $this->encryption !== null) {
            $payload['encryptedDocumentImages'] = array_map(
                static fn (EncryptedDocumentImage $image): array => $image->toArray(),
                $this->encryptedDocumentImages,
            );
            $payload['encryption'] = $this->encryption->toArray();
        }

        return $payload;
    }
}
