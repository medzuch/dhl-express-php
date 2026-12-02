<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Invoice;

/**
 * Result of a standalone invoice-data upload
 * (`POST /invoices/upload-invoice-data`).
 *
 * Mirrors `supermodelIoLogisticsExpressUploadInvoiceDataResponse`:
 * `status` is DHL's outcome (`OK`), and `warnings` lists DHL's
 * soft-validation messages as-is (empty when there are none).
 */
final readonly class UploadInvoiceDataResponse
{
    /**
     * @param list<string> $warnings
     */
    public function __construct(
        public string $status,
        public array $warnings = [],
    ) {
    }
}
