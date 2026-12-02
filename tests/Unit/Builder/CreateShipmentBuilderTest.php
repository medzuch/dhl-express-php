<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Builder;

use DateTimeImmutable;
use Medzuch\DhlExpress\Builder\CreateShipmentBuilder;
use Medzuch\DhlExpress\Dto\Common\Account;
use Medzuch\DhlExpress\Dto\Shipment\ContactAddress;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Dto\Shipment\ImageOption;
use Medzuch\DhlExpress\Dto\Shipment\OutputImageProperties;
use Medzuch\DhlExpress\Dto\Shipment\Package;
use Medzuch\DhlExpress\Dto\Shipment\Pickup;
use Medzuch\DhlExpress\Dto\Shipment\ValueAddedService;
use Medzuch\DhlExpress\Enum\AccountTypeCode;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DimensionUnit;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\Enum\Incoterm;
use Medzuch\DhlExpress\Enum\LabelEncodingFormat;
use Medzuch\DhlExpress\Enum\UnitSystem;
use Medzuch\DhlExpress\Enum\WeightUnit;
use Medzuch\DhlExpress\Exception\InvalidRequestException;
use Medzuch\DhlExpress\ValueObject\AccountNumber;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use Medzuch\DhlExpress\ValueObject\Dimensions;
use Medzuch\DhlExpress\ValueObject\PhoneNumber;
use Medzuch\DhlExpress\ValueObject\PostalCode;
use Medzuch\DhlExpress\ValueObject\Weight;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CreateShipmentBuilderTest extends TestCase
{
    public function testBuildsValidRequestFromMinimalInput(): void
    {
        $request = $this->minimalDomesticBuilder()->build();

        self::assertSame('N', $request->productCode);
        self::assertCount(1, $request->accounts);
        self::assertCount(1, $request->content->packages);
        self::assertFalse($request->content->isCustomsDeclarable);
        self::assertFalse($request->pickup->isRequested);
        self::assertSame('Prague', $request->customerDetails->shipperDetails->cityName);
        self::assertSame('Brno', $request->customerDetails->receiverDetails->cityName);
    }

    public function testAccumulatesAllMissingFieldsIntoOneException(): void
    {
        $builder = new CreateShipmentBuilder();

        try {
            $builder->build();
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException $exception) {
            $fields = array_column($exception->errors(), 'field');

            self::assertContains('shipper', $fields);
            self::assertContains('receiver', $fields);
            self::assertContains('plannedShippingDateAndTime', $fields);
            self::assertContains('productCode', $fields);
            self::assertContains('pickup', $fields);
            self::assertContains('isCustomsDeclarable', $fields);
            self::assertContains('content.description', $fields);
            self::assertContains('unitOfMeasurement', $fields);
            self::assertNotContains('content.incoterm', $fields);
            self::assertContains('accounts', $fields);
            self::assertContains('packages', $fields);
        }
    }

    public function testNonCustomsDeclarableShipmentWithoutIncotermOmitsIt(): void
    {
        $builder = (new CreateShipmentBuilder())
            ->withShipper($this->shipperContact())
            ->withReceiver($this->receiverContact())
            ->withPlannedShippingDate(new DateTimeImmutable('2026-06-01T13:00:00+00:00'))
            ->withProductCode('N')
            ->withPickup(new Pickup(false))
            ->withIsCustomsDeclarable(false)
            ->withContentDescription('Books')
            ->withUnitSystem(UnitSystem::Metric)
            // no withIncoterm()
            ->withAccount(new Account(AccountTypeCode::Shipper, new AccountNumber('123456789')))
            ->withPackage(new Package(weight: new Weight(1.0, WeightUnit::KG)));

        $request = $builder->build();

        self::assertNull($request->content->incoterm);
        self::assertArrayNotHasKey('incoterm', $request->toArray()['content']);
    }

    public function testToArrayIncludesIncoterm(): void
    {
        $payload = $this->minimalDomesticBuilder()->build()->toArray();

        self::assertArrayHasKey('content', $payload);
        self::assertArrayHasKey('incoterm', $payload['content']);
        self::assertSame('DAP', $payload['content']['incoterm']);
    }

    public function testRejectsCustomsDeclarableWithoutExportDeclaration(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withIsCustomsDeclarable(true);

        try {
            $builder->build();
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException $exception) {
            $fields = array_column($exception->errors(), 'field');

            self::assertContains('content.exportDeclarations', $fields);
        }
    }

    public function testRejectsMixedWeightUnitsAcrossPackages(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withPackage(new Package(new Weight(2.0, WeightUnit::LB)));

        try {
            $builder->build();
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException $exception) {
            $fields = array_column($exception->errors(), 'field');

            self::assertContains('packages[1].weight.unit', $fields);
        }
    }

    public function testRejectsMixedDimensionUnitsAcrossPackages(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withPackage(new Package(
                weight: new Weight(2.0, WeightUnit::KG),
                dimensions: new Dimensions(10.0, 10.0, 10.0, DimensionUnit::IN),
            ));

        try {
            $builder->build();
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException $exception) {
            $fields = array_column($exception->errors(), 'field');

            self::assertContains('packages[1].dimensions.unit', $fields);
        }
    }

    public function testImperialDimensionsWithMetricWeightsUsingDimensionUnitSystem(): void
    {
        $request = (new CreateShipmentBuilder())
            ->withShipper($this->shipperContact())
            ->withReceiver($this->receiverContact())
            ->withPlannedShippingDate(new DateTimeImmutable('2026-06-01T13:00:00+00:00'))
            ->withProductCode('N')
            ->withPickup(new Pickup(false))
            ->withIsCustomsDeclarable(false)
            ->withContentDescription('Books')
            ->withUnitSystem(UnitSystem::Metric)
            ->withDimensionUnitSystem(UnitSystem::Imperial)
            ->withAccount(new Account(AccountTypeCode::Shipper, new AccountNumber('123456789')))
            ->withPackage(new Package(
                weight: new Weight(2.0, WeightUnit::KG),
                dimensions: new Dimensions(10.0, 10.0, 10.0, DimensionUnit::IN),
            ))
            ->build();

        $content = $request->toArray()['content'];

        self::assertSame('metric', $content['unitOfMeasurement']);
        self::assertSame('imperial', $content['dimensionUnitOfMeasurement']);
    }

    public function testDimensionsAreValidatedAgainstDimensionUnitSystemWhenSet(): void
    {
        $builder = (new CreateShipmentBuilder())
            ->withShipper($this->shipperContact())
            ->withReceiver($this->receiverContact())
            ->withPlannedShippingDate(new DateTimeImmutable('2026-06-01T13:00:00+00:00'))
            ->withProductCode('N')
            ->withPickup(new Pickup(false))
            ->withIsCustomsDeclarable(false)
            ->withContentDescription('Books')
            ->withUnitSystem(UnitSystem::Metric)
            ->withDimensionUnitSystem(UnitSystem::Imperial)
            ->withAccount(new Account(AccountTypeCode::Shipper, new AccountNumber('123456789')))
            ->withPackage(new Package(
                weight: new Weight(2.0, WeightUnit::KG),
                dimensions: new Dimensions(10.0, 10.0, 10.0, DimensionUnit::CM),
            ));

        try {
            $builder->build();
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException $exception) {
            $fields = array_column($exception->errors(), 'field');

            self::assertContains('packages[0].dimensions.unit', $fields);
            self::assertNotContains('packages[0].weight.unit', $fields);
        }
    }

    public function testRejectsMoreThanThreeAccounts(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withAccount(new Account(AccountTypeCode::Payer, new AccountNumber('111111111')))
            ->withAccount(new Account(AccountTypeCode::DutiesTaxes, new AccountNumber('222222222')))
            ->withAccount(new Account(AccountTypeCode::Shipper, new AccountNumber('333333333')));

        try {
            $builder->build();
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException $exception) {
            $fields = array_column($exception->errors(), 'field');

            self::assertContains('accounts', $fields);
        }
    }

    public function testFluentSettersCarryAllOptionalFields(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withProductCode('N', 'N')
            ->withValueAddedService(new ValueAddedService('II', value: 50.0))
            ->withDeclaredValue(50.0, 'EUR')
            ->withOutputImageProperties(new OutputImageProperties(
                encodingFormat: LabelEncodingFormat::Pdf,
                imageOptions: [new ImageOption(typeCode: 'label', isRequested: true)],
            ))
            ->withGetRateEstimates(true);

        $request = $builder->build();

        self::assertSame('N', $request->localProductCode);
        self::assertSame('Books', $request->content->description);
        self::assertCount(1, $request->valueAddedServices);
        self::assertNotNull($request->outputImageProperties);
        self::assertSame(LabelEncodingFormat::Pdf, $request->outputImageProperties->encodingFormat);
        self::assertTrue($request->getRateEstimates);
    }

    public function testToArrayProducesExpectedTopLevelShape(): void
    {
        $payload = $this->minimalDomesticBuilder()->build()->toArray();

        self::assertArrayHasKey('plannedShippingDateAndTime', $payload);
        self::assertArrayHasKey('pickup', $payload);
        self::assertArrayHasKey('productCode', $payload);
        self::assertArrayHasKey('accounts', $payload);
        self::assertArrayHasKey('customerDetails', $payload);
        self::assertArrayHasKey('content', $payload);
        self::assertSame(['isRequested' => false], $payload['pickup']);
        self::assertSame('N', $payload['productCode']);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function allowedEncryptedImageCounts(): iterable
    {
        yield 'one image' => [1];
        yield 'ten images' => [10];
    }

    #[DataProvider('allowedEncryptedImageCounts')]
    public function testBuildsWithUpToTenEncryptedImages(int $count): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withDocumentEncryption(new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'));
        for ($i = 0; $i < $count; ++$i) {
            $builder->withEncryptedDocumentImage($this->encryptedImage());
        }

        $payload = $builder->build()->toArray();

        self::assertIsArray($payload['encryptedDocumentImages']);
        self::assertCount($count, $payload['encryptedDocumentImages']);
        self::assertSame(
            ['algorithm' => 'aes-256-cbc', 'symmetricKey' => 'c3ltbWV0cmlj', 'keyId' => 'key-1'],
            $payload['encryption'],
        );
    }

    public function testRejectsElevenEncryptedImages(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withDocumentEncryption(new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'));
        for ($i = 0; $i < 11; ++$i) {
            $builder->withEncryptedDocumentImage($this->encryptedImage());
        }

        self::assertSame(['encryptedDocumentImages'], $this->errorFields($builder));
    }

    public function testRejectsEncryptedImagesWithoutEncryption(): void
    {
        $builder = $this->minimalDomesticBuilder()->withEncryptedDocumentImage($this->encryptedImage());

        self::assertSame(['encryption'], $this->errorFields($builder));
    }

    public function testRejectsEncryptionWithoutEncryptedImages(): void
    {
        $builder = $this->minimalDomesticBuilder()
            ->withDocumentEncryption(new DocumentEncryption(symmetricKey: 'c3ltbWV0cmlj', keyId: 'key-1'));

        self::assertSame(['encryptedDocumentImages'], $this->errorFields($builder));
    }

    public function testReportsEncryptedImageErrorsAlongsideOtherErrors(): void
    {
        $builder = (new CreateShipmentBuilder())->withEncryptedDocumentImage($this->encryptedImage());

        $fields = $this->errorFields($builder);

        self::assertContains('encryption', $fields);
        self::assertContains('shipper', $fields);
        self::assertContains('packages', $fields);
    }

    /**
     * @return list<string>
     */
    private function errorFields(CreateShipmentBuilder $builder): array
    {
        try {
            $builder->build();
        } catch (InvalidRequestException $exception) {
            return array_column($exception->errors(), 'field');
        }

        self::fail('Expected InvalidRequestException');
    }

    private function encryptedImage(): EncryptedDocumentImage
    {
        return new EncryptedDocumentImage(
            content: 'Y2lwaGVydGV4dA==',
            initializationVector: 'aXY=',
            typeCode: EncryptedDocumentImageTypeCode::PAS,
            imageFormat: DocumentImageFormat::PDF,
            customerRoleType: CustomerRoleType::Receiver,
            countryCode: new CountryCode('DE'),
        );
    }

    private function minimalDomesticBuilder(): CreateShipmentBuilder
    {
        return (new CreateShipmentBuilder())
            ->withShipper($this->shipperContact())
            ->withReceiver($this->receiverContact())
            ->withPlannedShippingDate(new DateTimeImmutable('2026-06-01T13:00:00+00:00'))
            ->withProductCode('N')
            ->withPickup(new Pickup(false))
            ->withIsCustomsDeclarable(false)
            ->withContentDescription('Books')
            ->withUnitSystem(UnitSystem::Metric)
            ->withIncoterm(Incoterm::DAP)
            ->withAccount(new Account(AccountTypeCode::Shipper, new AccountNumber('123456789')))
            ->withPackage(new Package(
                weight: new Weight(1.0, WeightUnit::KG),
                dimensions: new Dimensions(20.0, 15.0, 10.0, DimensionUnit::CM),
            ));
    }

    private function shipperContact(): ContactAddress
    {
        return new ContactAddress(
            countryCode: new CountryCode('CZ'),
            postalCode: new PostalCode('14800'),
            cityName: 'Prague',
            addressLine1: 'Vaclavske namesti 1',
            phone: new PhoneNumber('+420 222 333 444'),
            companyName: 'Alfa Trading s.r.o.',
            fullName: 'Jan Nowak',
        );
    }

    private function receiverContact(): ContactAddress
    {
        return new ContactAddress(
            countryCode: new CountryCode('CZ'),
            postalCode: new PostalCode('60200'),
            cityName: 'Brno',
            addressLine1: 'Namesti Svobody 10',
            phone: new PhoneNumber('+420 555 666 777'),
            companyName: 'Receiver s.r.o.',
            fullName: 'Receiver Name',
        );
    }
}
