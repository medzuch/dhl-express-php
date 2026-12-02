<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Common;

use Medzuch\DhlExpress\Dto\Common\Measurement;
use PHPUnit\Framework\TestCase;

final class MeasurementTest extends TestCase
{
    public function testExposesValueAndUnitOfMeasure(): void
    {
        $measurement = new Measurement(value: 70.0, uom: 'KG');

        self::assertSame(70.0, $measurement->value);
        self::assertSame('KG', $measurement->uom);
    }
}
