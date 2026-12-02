<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\ServicePoint;

/**
 * A holiday exception to a service point's regular opening hours.
 *
 * For a closed period (`openingHours.holidays.closed[]`), `from` and
 * `to` are dates and `date` is `null`. For a special opening
 * (`openingHours.holidays.open[]`), `date` is the day and `from`/`to`
 * are the opening and closing times. Values are DHL's strings.
 */
final readonly class HolidayPeriod
{
    public function __construct(
        public ?string $from = null,
        public ?string $to = null,
        public ?string $date = null,
    ) {
    }
}
