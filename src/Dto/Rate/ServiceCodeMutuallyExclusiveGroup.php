<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

/**
 * A group of value-added services of which a shipment may use at most
 * one (`serviceCodeMutuallyExclusiveGroups[]` on rate, landed-cost and
 * product responses).
 *
 * `serviceCodes` are DHL's raw codes, so a code the
 * {@see \Medzuch\DhlExpress\Enum\ServiceCode} enum does not model never
 * breaks hydration; map them with `ServiceCode::tryFrom()` when needed.
 */
final readonly class ServiceCodeMutuallyExclusiveGroup
{
    /**
     * @param list<string> $serviceCodes
     */
    public function __construct(
        public ?string $serviceCodeRuleName = null,
        public ?string $description = null,
        public array $serviceCodes = [],
    ) {
    }
}
