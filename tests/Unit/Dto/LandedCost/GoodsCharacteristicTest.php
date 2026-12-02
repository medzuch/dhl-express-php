<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\LandedCost;

use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\LandedCost\GoodsCharacteristic;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GoodsCharacteristicTest extends TestCase
{
    public function testSerializesTypeCodeAndValue(): void
    {
        $characteristic = new GoodsCharacteristic(typeCode: 'IMPORTER', value: 'Registered');

        self::assertSame(['typeCode' => 'IMPORTER', 'value' => 'Registered'], $characteristic->toArray());
    }

    public function testAcceptsTheMaximumLengths(): void
    {
        $characteristic = new GoodsCharacteristic(typeCode: str_repeat('T', 35), value: str_repeat('v', 50));

        self::assertSame(35, strlen($characteristic->typeCode));
        self::assertSame(50, strlen($characteristic->value));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'empty type code' => ['', 'Registered', 'typeCode'];
        yield 'type code over 35' => [str_repeat('T', 36), 'Registered', 'typeCode'];
        yield 'empty value' => ['IMPORTER', '', 'value'];
        yield 'value over 50' => ['IMPORTER', str_repeat('v', 51), 'value'];
    }

    #[DataProvider('invalidInputs')]
    public function testRejectsInputOutsideTheSchema(string $typeCode, string $value, string $field): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($field);

        new GoodsCharacteristic(typeCode: $typeCode, value: $value);
    }
}
