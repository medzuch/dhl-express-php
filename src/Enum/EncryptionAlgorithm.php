<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Enum;

/**
 * Algorithm the caller used to encrypt PII document images.
 *
 * Source: `encryption.algorithm` enum in
 * `specs/dhl/dpdhl-express-api-3.4.0_9.yaml`, which defines only
 * `aes-256-cbc` (also the schema default). Not listed in
 * `ExpressReferenceData_2026-10-25.xlsx` or the 3.4.0 reference data
 * guide. Used inside
 * {@see \Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption}.
 */
enum EncryptionAlgorithm: string
{
    case Aes256Cbc = 'aes-256-cbc';
}
