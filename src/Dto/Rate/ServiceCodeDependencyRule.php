<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

/**
 * One rule in a service dependency group: when the group's dependent
 * service is used, the `requiredServiceCodes` (DHL's raw codes) must be
 * used too, under the stated condition.
 */
final readonly class ServiceCodeDependencyRule
{
    /**
     * @param list<string> $requiredServiceCodes
     */
    public function __construct(
        public ?string $dependencyRuleName = null,
        public ?string $dependencyDescription = null,
        public ?string $dependencyCondition = null,
        public array $requiredServiceCodes = [],
    ) {
    }
}
