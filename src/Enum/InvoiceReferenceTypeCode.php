<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Enum;

/**
 * Reference type code allowed at the invoice level
 * (`exportDeclarations[].invoice.customerReferences[].typeCode`).
 *
 * 44 codes, matching the 3.4.0 OpenAPI enum for this field. The three
 * DHL sources disagree here, so the two-of-three rule decides:
 * - 16 codes are listed by all three sources.
 * - `AKO`, `SME` and `USM` are listed by the 2026-10-25 workbook
 *   (`invoiceReferenceType` sheet) and the OpenAPI spec, but not by
 *   the 3.4.0 reference data guide.
 * - 25 codes are listed by the OpenAPI spec and the guide, but not by
 *   the workbook, which has only 20 invoice-level codes.
 * - `INB` (In Bond shipment) is listed only by the workbook and is not
 *   modelled; the spec and guide place it at the line-item level
 *   ({@see LineItemReferenceTypeCode::INB}).
 *
 * Each case not listed by all three sources names its sources in its
 * docblock. Multiple MRN entries are allowed at this level.
 */
enum InvoiceReferenceTypeCode: string
{
    case ACL = 'ACL';
    case AES = 'AES';
    case CID = 'CID';
    case CN = 'CN';
    case CU = 'CU';
    case FTR = 'FTR';
    case ITN = 'ITN';
    case MRN = 'MRN';
    case OID = 'OID';
    case PON = 'PON';
    case PTA = 'PTA';
    case PX = 'PX';
    case RMA = 'RMA';
    /**
     * Not in the 3.4.0 reference data guide; listed by the 2026-10-25
     * workbook and the 3.4.0 OpenAPI spec (two-of-three rule).
     */
    case SME = 'SME';
    case TAR = 'TAR';
    case TCO = 'TCO';
    case UCN = 'UCN';
    /**
     * Not in the 3.4.0 reference data guide; listed by the 2026-10-25
     * workbook and the 3.4.0 OpenAPI spec (two-of-three rule).
     */
    case USM = 'USM';
    /**
     * AKO — Destination Tax Right-To-Use.
     * Not in the 3.4.0 reference data guide; listed by the 2026-10-25
     * workbook and the 3.4.0 OpenAPI spec (two-of-three rule).
     */
    case AKO = 'AKO';
    /**
     * AAM — AWB Ref #.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case AAM = 'AAM';
    /**
     * ABT — Goods Declaration number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case ABT = 'ABT';
    /**
     * ADA — Buyer Reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case ADA = 'ADA';
    /**
     * AFD — 1496 Item number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case AFD = 'AFD';
    /**
     * ANT — Consignee Reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case ANT = 'ANT';
    /**
     * BKN — Booking Number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case BKN = 'BKN';
    /**
     * BOL — Bill of Lading Number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case BOL = 'BOL';
    /**
     * CDN — Customs Declaration number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case CDN = 'CDN';
    /**
     * COD — Cash On Delivery.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case COD = 'COD';
    /**
     * DSC — Weltpaket Reference.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case DSC = 'DSC';
    /**
     * FF — Freight forwarder's reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case FF = 'FF';
    /**
     * FN — Freight bill number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case FN = 'FN';
    /**
     * HWB — Shipment Identifiers.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case HWB = 'HWB';
    /**
     * IBC — Inbound center reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case IBC = 'IBC';
    /**
     * IPP — Insurance Policy Provider.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case IPP = 'IPP';
    /**
     * LLR — Load list reference.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case LLR = 'LLR';
    /**
     * MAB — Master Airwaybill Number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case MAB = 'MAB';
    /**
     * MWB — MAWB Reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case MWB = 'MWB';
    /**
     * OBC — Outbound center reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case OBC = 'OBC';
    /**
     * PD — Vendor Reference Number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case PD = 'PD';
    /**
     * PRN — Pickup request number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case PRN = 'PRN';
    /**
     * RTL — Return Leg waybill number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case RTL = 'RTL';
    /**
     * SID — Shipment ID 15 Digit CODA.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case SID = 'SID';
    /**
     * SS — Seller Reference number.
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case SS = 'SS';
    /**
     * SWN — Original Waybill number (Return).
     * Not in the 2026-10-25 workbook; listed by the 3.4.0 OpenAPI
     * spec and the 3.4.0 reference data guide (two-of-three rule).
     */
    case SWN = 'SWN';
}
