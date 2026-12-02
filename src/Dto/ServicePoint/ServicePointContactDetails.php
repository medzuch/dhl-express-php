<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

/**
 * How to reach a service point (`contactDetails`): phone number, a
 * link to its page, and DHL's contact type.
 */
final readonly class ServicePointContactDetails
{
    public function __construct(
        public ?string $phoneNumber = null,
        public ?string $linkUri = null,
        public ?string $contactType = null,
    ) {
    }
}
