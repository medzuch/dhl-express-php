<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Common;

use Medzuch\DhlExpress\Dto\Common\Dimensions;
use PHPUnit\Framework\TestCase;

final class DimensionsTest extends TestCase
{
    public function testExposesLengthWidthAndHeight(): void
    {
        $dimensions = new Dimensions(length: 15.0, width: 15.5, height: 40.0);

        self::assertSame(15.0, $dimensions->length);
        self::assertSame(15.5, $dimensions->width);
        self::assertSame(40.0, $dimensions->height);
    }

    public function testAcceptsZeroBecauseItOnlyReportsWhatDhlReturned(): void
    {
        $dimensions = new Dimensions(length: 0.0, width: 0.0, height: 0.0);

        self::assertSame(0.0, $dimensions->length);
    }
}
