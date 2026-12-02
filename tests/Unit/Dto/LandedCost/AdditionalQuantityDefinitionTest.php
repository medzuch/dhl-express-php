<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\LandedCost;

use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\LandedCost\AdditionalQuantityDefinition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdditionalQuantityDefinitionTest extends TestCase
{
    public function testSerializesTypeCodeAndAmount(): void
    {
        $definition = new AdditionalQuantityDefinition(typeCode: 'DPR', amount: 2.0);

        self::assertSame(['typeCode' => 'DPR', 'amount' => 2.0], $definition->toArray());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidTypeCodes(): iterable
    {
        yield 'empty' => [''];
        yield 'over 20 characters' => [str_repeat('T', 21)];
    }

    #[DataProvider('invalidTypeCodes')]
    public function testRejectsTypeCodeOutsideTheSchema(string $typeCode): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('typeCode');

        new AdditionalQuantityDefinition(typeCode: $typeCode, amount: 1.0);
    }
}
