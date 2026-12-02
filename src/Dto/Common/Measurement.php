<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Common;

/**
 * A value with its unit of measure, as DHL returns it in
 * `{value, uom}` objects (e.g. service point shipment and piece
 * limitations). `uom` is passed through unchanged (`KG`, `CM`, `PCS`, …).
 */
final readonly class Measurement
{
    public function __construct(
        public float $value,
        public string $uom,
    ) {
    }
}
