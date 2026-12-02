<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Enum;

/**
 * Customs document type code.
 *
 * 52 codes, matching the 3.4.0 OpenAPI enum for this field. The
 * sources disagree, so the two-of-three rule decides:
 * - 47 codes are listed by all three sources.
 * - `ATR`, `CHD`, `CHP`, `CP2` and `HLC` are listed by the OpenAPI
 *   spec and the 3.4.0 reference data guide, but not by the
 *   `documentTypeCode` sheet of `ExpressReferenceData_2026-10-25.xlsx`
 *   (see their case docblocks).
 * - `APP`, `EDC`, `FSP`, `IMP`, `MFD` and `PPY` are listed only by the
 *   workbook and are not modelled.
 * - `CHA` and `POA` were retired by DHL; only the guide still lists
 *   them, and they are not modelled.
 *
 * The same value space applies at the declaration level and the
 * line-item level, so a single enum covers both contexts. The wire
 * code `972` cannot start a PHP case name so it gets a descriptive
 * name (`T2LFDispense`) — the wire code remains on `->value`.
 */
enum CustomsDocumentTypeCode: string
{
    case T2LFDispense = '972';
    case AHC = 'AHC';
    case ALC = 'ALC';
    case ATA = 'ATA';
    case BEX = 'BEX';
    case CIT = 'CIT';
    case CIV = 'CIV';
    case CI2 = 'CI2';
    case COO = 'COO';
    case CPA = 'CPA';
    case CRL = 'CRL';
    case CSD = 'CSD';
    case DEX = 'DEX';
    case DGD = 'DGD';
    case DLI = 'DLI';
    case DOV = 'DOV';
    case ELP = 'ELP';
    case EU1 = 'EU1';
    case EU2 = 'EU2';
    case EUS = 'EUS';
    case EXL = 'EXL';
    case FMA = 'FMA';
    case HWB = 'HWB';
    case INV = 'INV';
    case IPA = 'IPA';
    case JLC = 'JLC';
    case LIC = 'LIC';
    case LNP = 'LNP';
    case NID = 'NID';
    case PAS = 'PAS';
    case PFI = 'PFI';
    case PHY = 'PHY';
    case PLI = 'PLI';
    case PCH = 'PCH';
    case ROD = 'ROD';
    case T2M = 'T2M';
    case TAD = 'TAD';
    case TCS = 'TCS';
    case VET = 'VET';
    case VEX = 'VEX';
    case ORD = 'ORD';
    case OEI = 'OEI';
    case RGR = 'RGR';
    case ICD = 'ICD';
    case BLI = 'BLI';
    case EAD = 'EAD';
    case ETD = 'ETD';
    /**
     * ATR — Preference Certificate ATR.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case ATR = 'ATR';
    /**
     * CHD — CHED-D (Common Health Entry Document for Feed and Food of Non-Animal Origin).
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case CHD = 'CHD';
    /**
     * CHP — CHED-P (Common Health Entry Document for Products).
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case CHP = 'CHP';
    /**
     * CP2 — CHED-PP.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case CP2 = 'CP2';
    /**
     * HLC — Health Products Regulatory Authority (HPRA) Licensing Requirements.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case HLC = 'HLC';
}
