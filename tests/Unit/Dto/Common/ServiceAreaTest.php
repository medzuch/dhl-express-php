<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Common;

use Medzuch\DhlExpress\Dto\Common\ServiceArea;
use PHPUnit\Framework\TestCase;

final class ServiceAreaTest extends TestCase
{
    public function testExposesEveryCodeDhlProvides(): void
    {
        $area = new ServiceArea(
            code: 'PRG',
            description: 'Prague-CZ',
            facilityCode: 'PRG',
            inboundSortCode: 'IN1',
            outboundSortCode: 'OUT1',
        );

        self::assertSame('PRG', $area->code);
        self::assertSame('Prague-CZ', $area->description);
        self::assertSame('PRG', $area->facilityCode);
        self::assertSame('IN1', $area->inboundSortCode);
        self::assertSame('OUT1', $area->outboundSortCode);
    }

    public function testOnlyTheCodeIsRequired(): void
    {
        $area = new ServiceArea(code: 'BNE');

        self::assertSame('BNE', $area->code);
        self::assertNull($area->description);
        self::assertNull($area->facilityCode);
        self::assertNull($area->inboundSortCode);
        self::assertNull($area->outboundSortCode);
    }
}
