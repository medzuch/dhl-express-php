<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

use Medzuch\DhlExpress\Dto\Common\Measurement;

/**
 * Per-piece limits a service point accepts
 * (`shipmentLimitationsByPiece`): three size limits, as DHL numbers
 * them, and the maximum piece weight, each with its unit of measure.
 */
final readonly class PieceLimitations
{
    public function __construct(
        public ?Measurement $pieceSizeLimit1 = null,
        public ?Measurement $pieceSizeLimit2 = null,
        public ?Measurement $pieceSizeLimit3 = null,
        public ?Measurement $maxPieceWeight = null,
    ) {
    }
}
