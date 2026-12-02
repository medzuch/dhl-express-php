<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Rate;

/**
 * The dependency rules attached to one value-added service
 * (`serviceCodeDependencyRuleGroups[]` on rate, landed-cost and
 * product responses). `dependentServiceCode` is DHL's raw code.
 */
final readonly class ServiceCodeDependencyRuleGroup
{
    /**
     * @param list<ServiceCodeDependencyRule> $dependencyRuleGroup
     */
    public function __construct(
        public string $dependentServiceCode,
        public array $dependencyRuleGroup = [],
    ) {
    }
}
