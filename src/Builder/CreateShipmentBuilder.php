<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Builder;

use DateTimeImmutable;
use Medzuch\DhlExpress\Dto\Common\Account;
use Medzuch\DhlExpress\Dto\Shipment\AdditionalInformationRequest;
use Medzuch\DhlExpress\Dto\Shipment\ContactAddress;
use Medzuch\DhlExpress\Dto\Shipment\Content;
use Medzuch\DhlExpress\Dto\Shipment\CreateShipmentRequest;
use Medzuch\DhlExpress\Dto\Shipment\CustomerDetails;
use Medzuch\DhlExpress\Dto\Shipment\DangerousGoods;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Dto\Shipment\DocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\EstimatedDeliveryDateRequest;
use Medzuch\DhlExpress\Dto\Shipment\ExportDeclaration;
use Medzuch\DhlExpress\Dto\Shipment\Identifier;
use Medzuch\DhlExpress\Dto\Shipment\OnDemandDelivery;
use Medzuch\DhlExpress\Dto\Shipment\OutputImageProperties;
use Medzuch\DhlExpress\Dto\Shipment\Package;
use Medzuch\DhlExpress\Dto\Shipment\PackageReference;
use Medzuch\DhlExpress\Dto\Shipment\ParentShipment;
use Medzuch\DhlExpress\Dto\Shipment\Pickup;
use Medzuch\DhlExpress\Dto\Shipment\PrepaidCharge;
use Medzuch\DhlExpress\Dto\Shipment\ShipmentNotification;
use Medzuch\DhlExpress\Dto\Shipment\ShipmentParty;
use Medzuch\DhlExpress\Dto\Shipment\ValueAddedService;
use Medzuch\DhlExpress\Enum\AccountTypeCode;
use Medzuch\DhlExpress\Enum\DangerousGoodsServiceCode;
use Medzuch\DhlExpress\Enum\Incoterm;
use Medzuch\DhlExpress\Enum\UnitSystem;
use Medzuch\DhlExpress\Exception\InvalidRequestException;

/**
 * Fluent builder for {@see CreateShipmentRequest}.
 *
 * Embodies the validation strategy: constructor-level validation (VOs
 * and DTOs) has already happened by the time setters run; the builder
 * enforces cross-field rules and throws a single
 * {@see InvalidRequestException} carrying every issue.
 *
 * Cross-field rules enforced at `build()`:
 * - All required fields present (shipper, receiver,
 *   plannedShippingDateAndTime, productCode, ≥1 account, ≥1 package,
 *   contentDescription, unitOfMeasurement, isCustomsDeclarable, and
 *   pickup all explicitly set).
 * - Accounts: 1–3. Packages: 1–999.
 * - Per-package weight unit must match the shipment-level {@see UnitSystem};
 *   dimension units must match `dimensionUnitOfMeasurement` when set,
 *   otherwise the shipment-level unit.
 * - `isCustomsDeclarable=true` ⇒ at least one export declaration; at most 100.
 * - Each export declaration without its own incoterm inherits the
 *   shipment-level incoterm; a declaration with neither is rejected.
 * - Invoice numbers must be unique across export declarations (DHL 7188).
 * - Content description must not be empty or only whitespace/pipes (DHL 7191),
 *   must not start with whitespace, and is at most 70 characters.
 * - Each export declaration fits the Create Shipment line-item limits
 *   (≤ 999 line items, each numbered ≤ 999).
 * - DG VAS code present ⇒ `dangerousGoods` block required.
 * - Insurance VAS (`II`) ⇒ `declaredValue` required.
 * - DDP incoterm (shipment-level or on any declaration) ⇒ at least one
 *   `DutiesTaxes` account required.
 * - Cross-border outside EU customs territory ⇒ `isCustomsDeclarable=true` required
 *   (intra-EU shipments are exempt). Territory list: 27 EU member states + Monaco +
 *   French outermost regions (GP, MQ, GF, RE, YT). Northern Ireland (GB) detected
 *   via "BT" postal-code prefix. Known limitation: Canary Islands/Ceuta/Melilla (ES)
 *   cannot be distinguished from mainland Spain.
 * - Line-item price×quantity sum across all export declarations must equal
 *   `declaredValue` within ±0.01 when both are provided.
 * - Encrypted (PII) document images: at most 10, and present exactly when
 *   `encryption` parameters are set.
 */
final class CreateShipmentBuilder
{
    /**
     * ISO 3166-1 alpha-2 codes whose shipments are treated as intra-EU customs
     * territory and therefore exempt from `isCustomsDeclarable=true`.
     *
     * Includes the 27 EU member states plus territories that are legally part
     * of the EU customs union despite not being full EU members or having their
     * own ISO codes:
     * - MC (Monaco) — full customs union member via convention with France.
     * - GP, MQ, GF, RE, YT (French outermost regions) — integral parts of
     *   France under EU law; all carry their own ISO 3166-1 alpha-2 codes.
     *
     * Northern Ireland (GB) is handled separately in
     * {@see self::isInEuCustomsTerritory()}: it follows EU single-market rules
     * for goods under the Windsor Framework and every NI address carries a
     * postal code starting with "BT" — no other UK region uses that prefix.
     *
     * Known limitation — cannot be resolved at country-code level:
     * - Canary Islands / Ceuta / Melilla (code ES): Canary Islands are outside
     *   the EU customs territory; Ceuta and Melilla are too. All share the ES
     *   code with mainland Spain. The builder conservatively treats all ES
     *   shipments as intra-EU — DHL server-side validation catches the
     *   exceptions for these territories.
     *
     * @var list<string>
     */
    private const EU_CUSTOMS_TERRITORY = [
        // 27 EU member states
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
        'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
        'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        // Monaco — EU customs union via convention with France
        'MC',
        // French outermost regions (own ISO codes, part of EU customs territory)
        'GP', 'MQ', 'GF', 'RE', 'YT',
    ];

    /** Schema maximum of `encryptedDocumentImages`. */
    private const MAX_ENCRYPTED_DOCUMENT_IMAGES = 10;

    /** Schema maximum of `content.exportDeclarations` (DHL's account default is 5). */
    private const MAX_EXPORT_DECLARATIONS = 100;

    private ?DateTimeImmutable $plannedShippingDateAndTime = null;
    private ?Pickup $pickup = null;
    private ?string $productCode = null;
    private ?string $localProductCode = null;
    private ?ContactAddress $shipper = null;
    private ?ContactAddress $receiver = null;
    private ?ShipmentParty $buyer = null;
    private ?ShipmentParty $importer = null;
    private ?ShipmentParty $exporter = null;
    private ?ShipmentParty $seller = null;
    private ?ShipmentParty $payer = null;
    private ?ShipmentParty $manufacturer = null;
    private ?ShipmentParty $ultimateConsignee = null;
    private ?ShipmentParty $broker = null;
    /** @var list<Account> */
    private array $accounts = [];
    /** @var list<Package> */
    private array $packages = [];
    private ?bool $isCustomsDeclarable = null;
    private ?string $contentDescription = null;
    private ?UnitSystem $unitOfMeasurement = null;
    private ?UnitSystem $dimensionUnitOfMeasurement = null;
    private ?Incoterm $incoterm = null;
    /** @var list<ValueAddedService> */
    private array $valueAddedServices = [];
    private ?OutputImageProperties $outputImageProperties = null;
    private ?bool $getRateEstimates = null;
    /** @var list<ExportDeclaration> */
    private array $exportDeclarations = [];
    private ?DangerousGoods $dangerousGoods = null;
    private ?float $declaredValue = null;
    private ?string $declaredValueCurrency = null;
    private ?bool $areMorePackagesToBeAddedLater = null;
    private ?string $usFilingTypeValue = null;
    /** @var list<PackageReference> */
    private array $customerReferences = [];
    /** @var list<Identifier> */
    private array $shipmentIdentifiers = [];
    /** @var list<DocumentImage> */
    private array $documentImages = [];
    /** @var list<EncryptedDocumentImage> */
    private array $encryptedDocumentImages = [];
    private ?DocumentEncryption $documentEncryption = null;
    private ?OnDemandDelivery $onDemandDelivery = null;
    private ?bool $requestOndemandDeliveryURL = null;
    /** @var list<ShipmentNotification> */
    private array $shipmentNotifications = [];
    /** @var list<PrepaidCharge> */
    private array $prepaidCharges = [];
    private ?bool $getTransliteratedResponse = null;
    private ?EstimatedDeliveryDateRequest $estimatedDeliveryDate = null;
    /** @var list<AdditionalInformationRequest> */
    private array $additionalInformation = [];
    private ?ParentShipment $parentShipment = null;

    public function withPlannedShippingDate(DateTimeImmutable $dateTime): self
    {
        $this->plannedShippingDateAndTime = $dateTime;

        return $this;
    }

    public function withPickup(Pickup $pickup): self
    {
        $this->pickup = $pickup;

        return $this;
    }

    public function withProductCode(string $productCode, ?string $localProductCode = null): self
    {
        $this->productCode = $productCode;
        $this->localProductCode = $localProductCode;

        return $this;
    }

    public function withShipper(ContactAddress $address): self
    {
        $this->shipper = $address;

        return $this;
    }

    public function withReceiver(ContactAddress $address): self
    {
        $this->receiver = $address;

        return $this;
    }

    public function withBuyer(ShipmentParty $party): self
    {
        $this->buyer = $party;

        return $this;
    }

    public function withImporter(ShipmentParty $party): self
    {
        $this->importer = $party;

        return $this;
    }

    public function withExporter(ShipmentParty $party): self
    {
        $this->exporter = $party;

        return $this;
    }

    public function withSeller(ShipmentParty $party): self
    {
        $this->seller = $party;

        return $this;
    }

    public function withPayer(ShipmentParty $party): self
    {
        $this->payer = $party;

        return $this;
    }

    public function withManufacturer(ShipmentParty $party): self
    {
        $this->manufacturer = $party;

        return $this;
    }

    public function withUltimateConsignee(ShipmentParty $party): self
    {
        $this->ultimateConsignee = $party;

        return $this;
    }

    public function withBroker(ShipmentParty $party): self
    {
        $this->broker = $party;

        return $this;
    }

    public function withAccount(Account $account): self
    {
        $this->accounts[] = $account;

        return $this;
    }

    public function withPackage(Package $package): self
    {
        $this->packages[] = $package;

        return $this;
    }

    public function withIsCustomsDeclarable(bool $isCustomsDeclarable): self
    {
        $this->isCustomsDeclarable = $isCustomsDeclarable;

        return $this;
    }

    public function withContentDescription(string $description): self
    {
        $this->contentDescription = $description;

        return $this;
    }

    public function withUnitSystem(UnitSystem $unitSystem): self
    {
        $this->unitOfMeasurement = $unitSystem;

        return $this;
    }

    /**
     * Unit system for package dimensions when it differs from the
     * weight unit set by {@see self::withUnitSystem()}.
     */
    public function withDimensionUnitSystem(UnitSystem $unitSystem): self
    {
        $this->dimensionUnitOfMeasurement = $unitSystem;

        return $this;
    }

    /**
     * Shipment-level incoterm. Optional; when set it is also the default
     * for export declarations that carry no incoterm of their own.
     */
    public function withIncoterm(Incoterm $incoterm): self
    {
        $this->incoterm = $incoterm;

        return $this;
    }

    public function withValueAddedService(ValueAddedService $service): self
    {
        $this->valueAddedServices[] = $service;

        return $this;
    }

    public function withOutputImageProperties(OutputImageProperties $properties): self
    {
        $this->outputImageProperties = $properties;

        return $this;
    }

    public function withGetRateEstimates(bool $flag): self
    {
        $this->getRateEstimates = $flag;

        return $this;
    }

    /**
     * Appends an export declaration (MyDHL API 3.4.0 accepts 1–100 per
     * shipment; DHL's account default limit is 5).
     */
    public function addExportDeclaration(ExportDeclaration $declaration): self
    {
        $this->exportDeclarations[] = $declaration;

        return $this;
    }

    public function withDangerousGoods(DangerousGoods $dangerousGoods): self
    {
        $this->dangerousGoods = $dangerousGoods;

        return $this;
    }

    public function withDeclaredValue(float $value, string $currency): self
    {
        $this->declaredValue = $value;
        $this->declaredValueCurrency = $currency;

        return $this;
    }

    public function withAreMorePackagesToBeAddedLater(bool $flag): self
    {
        $this->areMorePackagesToBeAddedLater = $flag;

        return $this;
    }

    public function withUSFilingTypeValue(string $value): self
    {
        $this->usFilingTypeValue = $value;

        return $this;
    }

    public function withCustomerReference(PackageReference $reference): self
    {
        $this->customerReferences[] = $reference;

        return $this;
    }

    public function withShipmentIdentifier(Identifier $identifier): self
    {
        $this->shipmentIdentifiers[] = $identifier;

        return $this;
    }

    public function withDocumentImage(DocumentImage $image): self
    {
        $this->documentImages[] = $image;

        return $this;
    }

    /**
     * Append an encrypted (PII) document image. Requires
     * {@see self::withDocumentEncryption()} on the same shipment.
     */
    public function withEncryptedDocumentImage(EncryptedDocumentImage $image): self
    {
        $this->encryptedDocumentImages[] = $image;

        return $this;
    }

    /**
     * Set the `encryption` parameters DHL needs to decrypt the encrypted
     * document images added with {@see self::withEncryptedDocumentImage()}.
     */
    public function withDocumentEncryption(DocumentEncryption $encryption): self
    {
        $this->documentEncryption = $encryption;

        return $this;
    }

    public function withOnDemandDelivery(OnDemandDelivery $onDemandDelivery): self
    {
        $this->onDemandDelivery = $onDemandDelivery;

        return $this;
    }

    public function withRequestOndemandDeliveryURL(bool $flag): self
    {
        $this->requestOndemandDeliveryURL = $flag;

        return $this;
    }

    public function withShipmentNotification(ShipmentNotification $notification): self
    {
        $this->shipmentNotifications[] = $notification;

        return $this;
    }

    public function withPrepaidCharge(PrepaidCharge $charge): self
    {
        $this->prepaidCharges[] = $charge;

        return $this;
    }

    public function withGetTransliteratedResponse(bool $flag): self
    {
        $this->getTransliteratedResponse = $flag;

        return $this;
    }

    public function withEstimatedDeliveryDate(EstimatedDeliveryDateRequest $request): self
    {
        $this->estimatedDeliveryDate = $request;

        return $this;
    }

    public function withAdditionalInformation(AdditionalInformationRequest $info): self
    {
        $this->additionalInformation[] = $info;

        return $this;
    }

    public function withParentShipment(ParentShipment $parent): self
    {
        $this->parentShipment = $parent;

        return $this;
    }

    /**
     * @throws InvalidRequestException when one or more cross-field rules fail
     */
    public function build(): CreateShipmentRequest
    {
        $shipper = $this->shipper;
        $receiver = $this->receiver;
        $plannedShippingDateAndTime = $this->plannedShippingDateAndTime;
        $productCode = $this->productCode;
        $pickup = $this->pickup;
        $isCustomsDeclarable = $this->isCustomsDeclarable;
        $contentDescription = $this->contentDescription;
        $unitOfMeasurement = $this->unitOfMeasurement;

        $errors = [];

        if ($shipper === null) {
            $errors[] = ['field' => 'shipper', 'message' => 'shipper is required'];
        }
        if ($receiver === null) {
            $errors[] = ['field' => 'receiver', 'message' => 'receiver is required'];
        }
        if ($plannedShippingDateAndTime === null) {
            $errors[] = ['field' => 'plannedShippingDateAndTime', 'message' => 'plannedShippingDateAndTime is required'];
        }
        if ($productCode === null) {
            $errors[] = ['field' => 'productCode', 'message' => 'productCode is required'];
        }
        if ($pickup === null) {
            $errors[] = ['field' => 'pickup', 'message' => 'pickup is required'];
        }
        if ($isCustomsDeclarable === null) {
            $errors[] = ['field' => 'isCustomsDeclarable', 'message' => 'isCustomsDeclarable is required'];
        }
        if ($contentDescription === null) {
            $errors[] = ['field' => 'content.description', 'message' => 'content description is required'];
        } elseif (preg_match('/^[\s|]*$/u', $contentDescription) === 1) {
            $errors[] = [
                'field' => 'content.description',
                'message' => 'content description must not be empty or consist only of whitespace and "|" characters',
            ];
        } else {
            if (preg_match('/^\s/u', $contentDescription) === 1) {
                $errors[] = [
                    'field' => 'content.description',
                    'message' => 'content description must not start with whitespace',
                ];
            }
            if (preg_match('/^.{71}/su', $contentDescription) === 1) {
                $errors[] = [
                    'field' => 'content.description',
                    'message' => 'content description must be at most 70 characters',
                ];
            }
        }
        if ($unitOfMeasurement === null) {
            $errors[] = ['field' => 'unitOfMeasurement', 'message' => 'unitOfMeasurement is required'];
        }

        $accountCount = count($this->accounts);
        if ($accountCount < 1) {
            $errors[] = ['field' => 'accounts', 'message' => 'at least one account is required'];
        } elseif ($accountCount > 3) {
            $errors[] = [
                'field' => 'accounts',
                'message' => sprintf('at most 3 accounts allowed; got %d', $accountCount),
            ];
        }

        $packageCount = count($this->packages);
        if ($packageCount < 1) {
            $errors[] = ['field' => 'packages', 'message' => 'at least one package is required'];
        } elseif ($packageCount > 999) {
            $errors[] = [
                'field' => 'packages',
                'message' => sprintf('at most 999 packages allowed; got %d', $packageCount),
            ];
        }

        $declarationCount = count($this->exportDeclarations);
        if ($isCustomsDeclarable === true && $declarationCount === 0) {
            $errors[] = [
                'field' => 'content.exportDeclarations',
                'message' => 'at least one export declaration is required when isCustomsDeclarable is true',
            ];
        } elseif ($declarationCount > self::MAX_EXPORT_DECLARATIONS) {
            $errors[] = [
                'field' => 'content.exportDeclarations',
                'message' => sprintf(
                    'at most %d export declarations allowed; got %d',
                    self::MAX_EXPORT_DECLARATIONS,
                    $declarationCount,
                ),
            ];
        }

        // Incoterm defaulting: declarations without their own incoterm
        // inherit the shipment-level one; with neither, the wire payload
        // would violate the 3.4.0 schema.
        $exportDeclarations = [];
        $seenInvoiceNumbers = [];
        foreach ($this->exportDeclarations as $index => $declaration) {
            if ($declaration->incoterm === null) {
                if ($this->incoterm === null) {
                    $errors[] = [
                        'field' => "content.exportDeclarations[{$index}].incoterm",
                        'message' => 'incoterm is required on the export declaration when no shipment-level incoterm is set',
                    ];
                } else {
                    $declaration = $declaration->withIncoterm($this->incoterm);
                }
            }
            $exportDeclarations[] = $declaration;

            foreach ($declaration->createShipmentErrors() as $field) {
                $errors[] = [
                    'field' => "content.exportDeclarations[{$index}].{$field}",
                    'message' => $field === 'lineItems'
                        ? 'at most 999 line items allowed per export declaration'
                        : 'line-item number must be at most 999',
                ];
            }

            $invoiceNumber = $declaration->invoice->number;
            if (isset($seenInvoiceNumbers[$invoiceNumber])) {
                $errors[] = [
                    'field' => "content.exportDeclarations[{$index}].invoice.number",
                    'message' => sprintf(
                        'invoice number "%s" is already used by export declaration %d',
                        $invoiceNumber,
                        $seenInvoiceNumbers[$invoiceNumber],
                    ),
                ];
            } else {
                $seenInvoiceNumbers[$invoiceNumber] = $index;
            }
        }

        // DG VAS rule: if any VAS has a DG service code, dangerousGoods block is required
        $dgVasIndex = null;
        foreach ($this->valueAddedServices as $index => $service) {
            if (DangerousGoodsServiceCode::tryFrom($service->serviceCode) !== null) {
                $dgVasIndex = $index;
                break;
            }
        }
        if ($dgVasIndex !== null && $this->dangerousGoods === null) {
            $errors[] = [
                'field' => 'dangerousGoods',
                'message' => 'dangerousGoods block is required when a dangerous-goods VAS service code is present',
            ];
        }
        // Inverse: caller supplied a DG block but no DG-coded VAS to attach it to.
        if ($this->dangerousGoods !== null && $dgVasIndex === null) {
            $errors[] = [
                'field' => 'valueAddedServices',
                'message' => 'a dangerous-goods VAS service code is required when a dangerousGoods block is provided',
            ];
        }

        // Insurance VAS rule: if VAS 'II' is present, declaredValue is required
        $hasInsuranceVas = false;
        foreach ($this->valueAddedServices as $service) {
            if ($service->serviceCode === 'II') {
                $hasInsuranceVas = true;
                break;
            }
        }
        if ($hasInsuranceVas && $this->declaredValue === null) {
            $errors[] = [
                'field' => 'content.declaredValue',
                'message' => 'declaredValue is required when insurance VAS (II) is present',
            ];
        }

        // DDP incoterm rule: at least one DutiesTaxes account required when the
        // shipment-level incoterm or any declaration's incoterm is DDP.
        $isDdp = $this->incoterm === Incoterm::DDP;
        foreach ($exportDeclarations as $declaration) {
            $isDdp = $isDdp || $declaration->incoterm === Incoterm::DDP;
        }
        if ($isDdp) {
            $hasDutiesTaxesAccount = false;
            foreach ($this->accounts as $account) {
                if ($account->typeCode === AccountTypeCode::DutiesTaxes) {
                    $hasDutiesTaxesAccount = true;
                    break;
                }
            }
            if (!$hasDutiesTaxesAccount) {
                $errors[] = [
                    'field' => 'accounts',
                    'message' => 'a duties-taxes account is required when incoterm is DDP',
                ];
            }
        }

        // EU intra-zone exemption rule: cross-border shipments outside the EU
        // customs territory require isCustomsDeclarable=true.
        if (
            $shipper !== null
            && $receiver !== null
            && $isCustomsDeclarable === false
            && $shipper->countryCode->value !== $receiver->countryCode->value
        ) {
            $shipperInEu = $this->isInEuCustomsTerritory($shipper);
            $receiverInEu = $this->isInEuCustomsTerritory($receiver);
            if (!($shipperInEu && $receiverInEu)) {
                $errors[] = [
                    'field' => 'isCustomsDeclarable',
                    'message' => 'cross-border shipment outside the EU customs territory requires isCustomsDeclarable=true',
                ];
            }
        }

        // ODD rule: onDemandDelivery requires buyerDetails to be populated
        // (per spec note on the onDemandDelivery schema).
        if ($this->onDemandDelivery !== null && $this->buyer === null) {
            $errors[] = [
                'field' => 'customerDetails.buyerDetails',
                'message' => 'buyerDetails is required when onDemandDelivery is set',
            ];
        }

        // Encrypted (PII) document images: schema limit, and they travel
        // together with the encryption parameters.
        if (count($this->encryptedDocumentImages) > self::MAX_ENCRYPTED_DOCUMENT_IMAGES) {
            $errors[] = [
                'field' => 'encryptedDocumentImages',
                'message' => sprintf(
                    'at most %d encrypted document images are allowed; got %d',
                    self::MAX_ENCRYPTED_DOCUMENT_IMAGES,
                    count($this->encryptedDocumentImages),
                ),
            ];
        }
        if ($this->encryptedDocumentImages !== [] && $this->documentEncryption === null) {
            $errors[] = [
                'field' => 'encryption',
                'message' => 'encryption is required when encryptedDocumentImages are present',
            ];
        }
        if ($this->documentEncryption !== null && $this->encryptedDocumentImages === []) {
            $errors[] = [
                'field' => 'encryptedDocumentImages',
                'message' => 'encryptedDocumentImages must contain at least one image when encryption is set',
            ];
        }

        // Line-item sum reconciliation: sum of (price × quantity) across all
        // declarations must equal declaredValue within ±0.01 when both are provided.
        if ($exportDeclarations !== [] && $this->declaredValue !== null) {
            $lineItemTotal = 0.0;
            foreach ($exportDeclarations as $declaration) {
                foreach ($declaration->lineItems as $item) {
                    $lineItemTotal += $item->price * $item->quantity->value;
                }
            }
            if (abs($lineItemTotal - $this->declaredValue) > 0.01) {
                $errors[] = [
                    'field' => 'content.exportDeclarations.lineItems',
                    'message' => sprintf(
                        'line-item total (%.2f) does not match declaredValue (%.2f)',
                        $lineItemTotal,
                        $this->declaredValue,
                    ),
                ];
            }
        }

        if ($unitOfMeasurement !== null) {
            $dimensionUnit = $this->dimensionUnitOfMeasurement ?? $unitOfMeasurement;
            $dimensionUnitField = $this->dimensionUnitOfMeasurement !== null
                ? 'dimensionUnitOfMeasurement'
                : 'unitOfMeasurement';
            foreach ($this->packages as $index => $package) {
                if ($package->weight->system() !== $unitOfMeasurement) {
                    $errors[] = [
                        'field' => "packages[{$index}].weight.unit",
                        'message' => sprintf(
                            'package weight unit (%s) does not match shipment unitOfMeasurement (%s)',
                            $package->weight->unit->value,
                            $unitOfMeasurement->value,
                        ),
                    ];
                }
                if ($package->dimensions !== null && $package->dimensions->system() !== $dimensionUnit) {
                    $errors[] = [
                        'field' => "packages[{$index}].dimensions.unit",
                        'message' => sprintf(
                            'package dimension unit (%s) does not match shipment %s (%s)',
                            $package->dimensions->unit->value,
                            $dimensionUnitField,
                            $dimensionUnit->value,
                        ),
                    ];
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidRequestException($errors);
        }

        // PHPStan narrowing — the validation block above proves these are non-null.
        if (
            $shipper === null
            || $receiver === null
            || $plannedShippingDateAndTime === null
            || $productCode === null
            || $pickup === null
            || $isCustomsDeclarable === null
            || $contentDescription === null
            || $unitOfMeasurement === null
        ) {
            throw new InvalidRequestException([
                ['field' => 'build', 'message' => 'internal: required field missing after validation'],
            ]);
        }

        // Attach the dangerousGoods payload to the matching DG-coded VAS.
        // Validated above: either both are present or both are absent.
        $valueAddedServices = $this->valueAddedServices;
        if ($this->dangerousGoods !== null && $dgVasIndex !== null) {
            $valueAddedServices[$dgVasIndex] = $valueAddedServices[$dgVasIndex]
                ->withDangerousGoods($this->dangerousGoods);
            $valueAddedServices = array_values($valueAddedServices);
        }

        return new CreateShipmentRequest(
            plannedShippingDateAndTime: $plannedShippingDateAndTime,
            pickup: $pickup,
            productCode: $productCode,
            accounts: $this->accounts,
            customerDetails: new CustomerDetails(
                shipperDetails: $shipper,
                receiverDetails: $receiver,
                buyerDetails: $this->buyer,
                importerDetails: $this->importer,
                exporterDetails: $this->exporter,
                sellerDetails: $this->seller,
                payerDetails: $this->payer,
                manufacturerDetails: $this->manufacturer,
                ultimateConsigneeDetails: $this->ultimateConsignee,
                brokerDetails: $this->broker,
            ),
            content: new Content(
                packages: $this->packages,
                isCustomsDeclarable: $isCustomsDeclarable,
                description: $contentDescription,
                incoterm: $this->incoterm,
                unitOfMeasurement: $unitOfMeasurement,
                declaredValue: $this->declaredValue,
                declaredValueCurrency: $this->declaredValueCurrency,
                exportDeclarations: $exportDeclarations,
                areMorePackagesToBeAddedLater: $this->areMorePackagesToBeAddedLater,
                USFilingTypeValue: $this->usFilingTypeValue,
                dimensionUnitOfMeasurement: $this->dimensionUnitOfMeasurement,
            ),
            localProductCode: $this->localProductCode,
            valueAddedServices: $valueAddedServices,
            outputImageProperties: $this->outputImageProperties,
            getRateEstimates: $this->getRateEstimates,
            customerReferences: $this->customerReferences,
            identifiers: $this->shipmentIdentifiers,
            documentImages: $this->documentImages,
            onDemandDelivery: $this->onDemandDelivery,
            requestOndemandDeliveryURL: $this->requestOndemandDeliveryURL,
            shipmentNotification: $this->shipmentNotifications,
            prepaidCharges: $this->prepaidCharges,
            getTransliteratedResponse: $this->getTransliteratedResponse,
            estimatedDeliveryDate: $this->estimatedDeliveryDate,
            getAdditionalInformation: $this->additionalInformation,
            parentShipment: $this->parentShipment,
            encryptedDocumentImages: $this->encryptedDocumentImages,
            encryption: $this->documentEncryption,
        );
    }

    /**
     * Returns true when the address is within the EU customs territory.
     *
     * Country-code lookup covers 27 EU member states plus Monaco and the
     * French outermost regions (GP, MQ, GF, RE, YT). Northern Ireland is
     * handled separately: it uses country code GB but every NI postal
     * code begins with "BT" — no other UK region shares that prefix.
     */
    private function isInEuCustomsTerritory(ContactAddress $address): bool
    {
        if (in_array($address->countryCode->value, self::EU_CUSTOMS_TERRITORY, true)) {
            return true;
        }

        // Northern Ireland: GB country code + BT postcode prefix
        if ($address->countryCode->value === 'GB' && str_starts_with($address->postalCode->value, 'BT')) {
            return true;
        }

        return false;
    }
}
