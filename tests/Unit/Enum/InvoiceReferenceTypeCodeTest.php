<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Enum;

use Medzuch\DhlExpress\Enum\InvoiceReferenceTypeCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InvoiceReferenceTypeCodeTest extends TestCase
{
    public function testCoversAllFortyFourInvoiceReferenceCodes(): void
    {
        self::assertCount(44, InvoiceReferenceTypeCode::cases());
    }

    public function testRepresentativeCodesResolveToTheirBackingValues(): void
    {
        self::assertSame('PON', InvoiceReferenceTypeCode::PON->value);
        self::assertSame('MRN', InvoiceReferenceTypeCode::MRN->value);
        self::assertSame('ITN', InvoiceReferenceTypeCode::ITN->value);
        self::assertSame('SME', InvoiceReferenceTypeCode::SME->value);
        self::assertSame('USM', InvoiceReferenceTypeCode::USM->value);
        self::assertSame('AKO', InvoiceReferenceTypeCode::AKO->value);
    }

    /**
     * Listed by the 3.4.0 OpenAPI spec and the 3.4.0 reference data
     * guide but not by the 2026-10-25 workbook.
     *
     * @return iterable<string, array{string}>
     */
    public static function codesKeptByMajority(): iterable
    {
        $codes = [
            'AAM', 'ABT', 'ADA', 'AFD', 'ANT', 'BKN', 'BOL', 'CDN', 'COD',
            'DSC', 'FF', 'FN', 'HWB', 'IBC', 'IPP', 'LLR', 'MAB', 'MWB',
            'OBC', 'PD', 'PRN', 'RTL', 'SID', 'SS', 'SWN',
        ];
        foreach ($codes as $code) {
            yield $code => [$code];
        }
    }

    #[DataProvider('codesKeptByMajority')]
    public function testCodesListedByTheSpecAndGuideAreAccepted(string $code): void
    {
        self::assertNotNull(InvoiceReferenceTypeCode::tryFrom($code));
    }

    /**
     * Listed only by the 2026-10-25 workbook; the spec and the guide
     * place it at the line-item level.
     *
     * @return iterable<string, array{string}>
     */
    public static function codesListedOnlyByTheWorkbook(): iterable
    {
        yield 'INB' => ['INB'];
    }

    #[DataProvider('codesListedOnlyByTheWorkbook')]
    public function testCodesListedOnlyByTheWorkbookAreNotAccepted(string $code): void
    {
        self::assertNull(InvoiceReferenceTypeCode::tryFrom($code));
    }

    public function testFromCanResolveKnownCode(): void
    {
        self::assertSame(InvoiceReferenceTypeCode::PON, InvoiceReferenceTypeCode::from('PON'));
    }

    public function testEachBackingValueIsAtLeastTwoUppercaseLetters(): void
    {
        foreach (InvoiceReferenceTypeCode::cases() as $case) {
            self::assertMatchesRegularExpression('/^[A-Z]{2,4}$/', $case->value);
        }
    }
}
