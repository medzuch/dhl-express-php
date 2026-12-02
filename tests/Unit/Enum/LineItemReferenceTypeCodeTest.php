<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Enum;

use Medzuch\DhlExpress\Enum\LineItemReferenceTypeCode;
use PHPUnit\Framework\TestCase;

final class LineItemReferenceTypeCodeTest extends TestCase
{
    public function testCoversAllFortySixLineItemCodes(): void
    {
        self::assertCount(46, LineItemReferenceTypeCode::cases());
    }

    public function testRepresentativeCodesResolveToTheirBackingValues(): void
    {
        self::assertSame('AFE', LineItemReferenceTypeCode::AFE->value);
        self::assertSame('BRD', LineItemReferenceTypeCode::BRD->value);
        self::assertSame('DGC', LineItemReferenceTypeCode::DGC->value);
        self::assertSame('PON', LineItemReferenceTypeCode::PON->value);
        self::assertSame('AKO', LineItemReferenceTypeCode::AKO->value);
        self::assertSame('MF', LineItemReferenceTypeCode::MF->value);
        self::assertSame('SRV', LineItemReferenceTypeCode::SRV->value);
    }

    /**
     * Listed by the 3.4.0 OpenAPI spec and the 3.4.0 reference data
     * guide but not by the 2026-10-25 workbook.
     */
    public function testCodesListedByTheSpecAndGuideAreAccepted(): void
    {
        self::assertSame('AAM', LineItemReferenceTypeCode::AAM->value);
        self::assertSame('INB', LineItemReferenceTypeCode::INB->value);
    }

    public function testFromCanResolveKnownCode(): void
    {
        self::assertSame(LineItemReferenceTypeCode::AFE, LineItemReferenceTypeCode::from('AFE'));
    }

    public function testEachBackingValueIsTwoToFourUppercaseLetters(): void
    {
        foreach (LineItemReferenceTypeCode::cases() as $case) {
            self::assertMatchesRegularExpression('/^[A-Z]{2,4}$/', $case->value);
        }
    }
}
