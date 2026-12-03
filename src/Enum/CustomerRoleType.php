<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Enum;

/**
 * The party an encrypted (PII) document image belongs to.
 *
 * Source: `encryptedDocumentImages[].customerRoleType` enum in
 * `specs/dhl/dpdhl-express-api-3.4.0_9.yaml`. Neither
 * `ExpressReferenceData_2026-10-25.xlsx` nor the 3.4.0 reference data
 * guide lists these values. They mirror the `customerDetails` party
 * names of Create Shipment. Used inside
 * {@see \Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage}.
 */
enum CustomerRoleType: string
{
    case Shipper = 'shipper';
    case Receiver = 'receiver';
    case Buyer = 'buyer';
    case Importer = 'importer';
    case Exporter = 'exporter';
    case Seller = 'seller';
    case Payer = 'payer';
    case Manufacturer = 'manufacturer';
    case UltimateConsignee = 'ultimateConsignee';
    case Broker = 'broker';
}
