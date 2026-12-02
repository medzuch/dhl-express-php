<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

/**
 * A service point's current capacity status (`capacityStatus`).
 *
 * DHL abbreviates the keys: `severity` is read from `sev` and
 * `description` from `dsc`.
 */
final readonly class CapacityStatus
{
    public function __construct(
        public ?string $severity = null,
        public ?string $description = null,
    ) {
    }
}
