<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Enum;

use Medzuch\DhlExpress\Enum\CustomsDocumentTypeCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CustomsDocumentTypeCodeTest extends TestCase
{
    public function testCoversFiftyTwoUniqueCustomsDocumentCodes(): void
    {
        self::assertCount(52, CustomsDocumentTypeCode::cases());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function retiredCodes(): iterable
    {
        // CHA/POA: retired by DHL. APP/EDC/FSP/IMP/MFD/PPY: listed only
        // by the workbook, not by the 3.4.0 OpenAPI spec or guide.
        foreach (['CHA', 'POA', 'APP', 'EDC', 'FSP', 'IMP', 'MFD', 'PPY'] as $code) {
            yield $code => [$code];
        }
    }

    #[DataProvider('retiredCodes')]
    public function testRetiredCodesAreNotAccepted(string $code): void
    {
        self::assertNull(CustomsDocumentTypeCode::tryFrom($code));
    }

    public function testRepresentativeCodesResolveToTheirBackingValues(): void
    {
        self::assertSame('INV', CustomsDocumentTypeCode::INV->value);
        self::assertSame('COO', CustomsDocumentTypeCode::COO->value);
        self::assertSame('PAS', CustomsDocumentTypeCode::PAS->value);
        self::assertSame('DGD', CustomsDocumentTypeCode::DGD->value);
    }

    /**
     * Listed by the 3.4.0 OpenAPI spec and the 3.4.0 reference data
     * guide but not by the 2026-10-25 workbook.
     *
     * @return iterable<string, array{string}>
     */
    public static function codesKeptByMajority(): iterable
    {
        foreach (['ATR', 'CHD', 'CHP', 'CP2', 'HLC'] as $code) {
            yield $code => [$code];
        }
    }

    #[DataProvider('codesKeptByMajority')]
    public function testCodesListedByTheSpecAndGuideAreAccepted(string $code): void
    {
        self::assertNotNull(CustomsDocumentTypeCode::tryFrom($code));
    }

    public function testDigitPrefixedWireCodeMapsToDescriptiveCaseName(): void
    {
        self::assertSame('972', CustomsDocumentTypeCode::T2LFDispense->value);
        self::assertSame(CustomsDocumentTypeCode::T2LFDispense, CustomsDocumentTypeCode::from('972'));
    }

    public function testFromCanResolveKnownCode(): void
    {
        self::assertSame(CustomsDocumentTypeCode::INV, CustomsDocumentTypeCode::from('INV'));
    }
}
