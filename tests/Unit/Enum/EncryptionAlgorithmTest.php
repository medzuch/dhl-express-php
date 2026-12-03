<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Enum;

use Medzuch\DhlExpress\Enum\EncryptionAlgorithm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncryptionAlgorithmTest extends TestCase
{
    private const SPEC_VALUES = ['aes-256-cbc'];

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
        self::assertSame($value, EncryptionAlgorithm::tryFrom($value)?->value);
    }

    public function testHasNoCasesBeyondTheSpec(): void
    {
        $values = array_map(static fn (EncryptionAlgorithm $case): string => $case->value, EncryptionAlgorithm::cases());
        sort($values);
        $expected = self::SPEC_VALUES;
        sort($expected);

        self::assertSame($expected, $values);
    }
}
