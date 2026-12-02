<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Enum;

use Medzuch\DhlExpress\Enum\CustomerRoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CustomerRoleTypeTest extends TestCase
{
    private const SPEC_VALUES = ['broker', 'buyer', 'exporter', 'importer', 'manufacturer', 'payer', 'receiver', 'seller', 'shipper', 'ultimateConsignee'];

    /**
     * @return iterable<string, array{string}>
     */
    public static function specValues(): iterable
    {
        foreach (self::SPEC_VALUES as $value) {
            yield $value => [$value];
        }
    }

    #[DataProvider('specValues')]
    public function testEverySpecValueMapsToACase(string $value): void
    {
        self::assertSame($value, CustomerRoleType::tryFrom($value)?->value);
    }

    public function testHasNoCasesBeyondTheSpec(): void
    {
        $values = array_map(static fn (CustomerRoleType $case): string => $case->value, CustomerRoleType::cases());
        sort($values);
        $expected = self::SPEC_VALUES;
        sort($expected);

        self::assertSame($expected, $values);
    }
}
