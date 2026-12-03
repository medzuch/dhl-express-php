<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Enum;

/**
 * Identity document type of an encrypted (PII) document image.
 *
 * Source: `encryptedDocumentImages[].typeCode` enum in
 * `specs/dhl/dpdhl-express-api-3.4.0_9.yaml` (Create Shipment and Upload
 * Image). Neither `ExpressReferenceData_2026-10-25.xlsx` nor the 3.4.0
 * reference data guide lists these codes. They are disjoint from the
 * paperless-trade {@see DocumentImageTypeCode} values, so the two enums
 * stay separate. Used inside
 * {@see \Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage}.
 */
enum EncryptedDocumentImageTypeCode: string
{
    /** Driver licence. */
    case DLI = 'DLI';
    /** National identity card. */
    case NID = 'NID';
    /** Organisation registration document. */
    case ORD = 'ORD';
    /** Passport. */
    case PAS = 'PAS';
}
