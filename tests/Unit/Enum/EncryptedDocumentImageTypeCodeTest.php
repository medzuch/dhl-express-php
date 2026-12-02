<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Enum;

use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncryptedDocumentImageTypeCodeTest extends TestCase
{
    private const SPEC_VALUES = ['DLI', 'NID', 'ORD', 'PAS'];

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
        self::assertSame($value, EncryptedDocumentImageTypeCode::tryFrom($value)?->value);
    }

    public function testHasNoCasesBeyondTheSpec(): void
    {
        $values = array_map(static fn (EncryptedDocumentImageTypeCode $case): string => $case->value, EncryptedDocumentImageTypeCode::cases());
        sort($values);
        $expected = self::SPEC_VALUES;
        sort($expected);

        self::assertSame($expected, $values);
    }
}
