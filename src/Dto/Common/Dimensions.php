<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Common;

/**
 * Length × width × height as reported in a DHL response (e.g. a
 * tracked piece's declared or actual dimensions). The unit lives on
 * the enclosing object (`unitOfMeasurements`).
 *
 * Unlike the request-side {@see \Medzuch\DhlExpress\ValueObject\Dimensions},
 * this DTO does not validate: it reports what DHL returned, and
 * hydration must never throw.
 */
final readonly class Dimensions
{
    public function __construct(
        public float $length,
        public float $width,
        public float $height,
    ) {
    }
}
