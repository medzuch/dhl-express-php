<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Shipment;

use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\Shipment\EncryptedDocumentImage;
use Medzuch\DhlExpress\Enum\CustomerRoleType;
use Medzuch\DhlExpress\Enum\DocumentImageFormat;
use Medzuch\DhlExpress\Enum\EncryptedDocumentImageTypeCode;
use Medzuch\DhlExpress\ValueObject\CountryCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionParameter;
use SensitiveParameter;

final class EncryptedDocumentImageTest extends TestCase
{
    private const CONTENT = 'U2FsdGVkX1+ciphertext-sample==';

    private const IV = 'AAECAwQFBgcICQoLDA0ODw==';

    public function testSerializesEveryRequiredField(): void
    {
        $image = new EncryptedDocumentImage(
            content: self::CONTENT,
            initializationVector: self::IV,
            typeCode: EncryptedDocumentImageTypeCode::PAS,
            imageFormat: DocumentImageFormat::PDF,
            customerRoleType: CustomerRoleType::Receiver,
            countryCode: new CountryCode('DE'),
        );

        self::assertSame([
            'typeCode' => 'PAS',
            'imageFormat' => 'PDF',
            'initializationVector' => self::IV,
            'content' => self::CONTENT,
            'customerRoleType' => 'receiver',
            'countryCode' => 'DE',
        ], $image->toArray());
    }

    public function testSerializesDivisionCodeWhenSet(): void
    {
        $image = $this->image(divisionCode: 'BY');

        self::assertSame('BY', $image->toArray()['divisionCode']);
    }

    public function testAcceptsDivisionCodeBoundaryLengths(): void
    {
        self::assertSame('BY', $this->image(divisionCode: 'BY')->divisionCode);
        self::assertSame(str_repeat('D', 35), $this->image(divisionCode: str_repeat('D', 35))->divisionCode);
    }

    public function testRejectsAThreeLetterCountryCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->image(countryCode: 'DEU');
    }

    /**
     * @return iterable<string, array{string, string, ?string, string}>
     */
    public static function invalidFields(): iterable
    {
        yield 'empty content' => ['', self::IV, null, 'content'];
        yield 'blank content' => [' ', self::IV, null, 'content'];
        yield 'empty initialization vector' => [self::CONTENT, '', null, 'initializationVector'];
        yield 'blank initialization vector' => [self::CONTENT, '  ', null, 'initializationVector'];
        yield '1-character division code' => [self::CONTENT, self::IV, 'B', 'divisionCode'];
        yield '36-character division code' => [self::CONTENT, self::IV, str_repeat('D', 36), 'divisionCode'];
    }

    #[DataProvider('invalidFields')]
    public function testRejectsInvalidFields(string $content, string $iv, ?string $divisionCode, string $field): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($field);

        $this->image(content: $content, initializationVector: $iv, divisionCode: $divisionCode);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function paddedFields(): iterable
    {
        yield 'content with trailing newline' => [self::CONTENT . "\n", self::IV, 'content'];
        yield 'content with leading space' => [' ' . self::CONTENT, self::IV, 'content'];
        yield 'initialization vector with trailing newline' => [self::CONTENT, self::IV . "\r\n", 'initializationVector'];
    }

    #[DataProvider('paddedFields')]
    public function testRejectsLeadingOrTrailingWhitespaceWithoutEchoingTheValue(
        string $content,
        string $iv,
        string $field,
    ): void {
        try {
            $this->image(content: $content, initializationVector: $iv);
            self::fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString($field, $e->getMessage());
            self::assertStringContainsString('whitespace', $e->getMessage());
            self::assertStringNotContainsString(self::CONTENT, $e->getMessage());
            self::assertStringNotContainsString(self::IV, $e->getMessage());
        }
    }

    public function testExceptionMessagesDoNotEchoContentOrInitializationVector(): void
    {
        foreach ([
            fn (): EncryptedDocumentImage => $this->image(initializationVector: ''),
            fn (): EncryptedDocumentImage => $this->image(content: ''),
            fn (): EncryptedDocumentImage => $this->image(divisionCode: 'B'),
        ] as $construct) {
            try {
                $construct();
                self::fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                self::assertStringNotContainsString(self::CONTENT, $e->getMessage());
                self::assertStringNotContainsString(self::IV, $e->getMessage());
            }
        }
    }

    public function testContentAndInitializationVectorAreRedactedFromStackTraces(): void
    {
        foreach (['content', 'initializationVector'] as $name) {
            $parameter = new ReflectionParameter([EncryptedDocumentImage::class, '__construct'], $name);
            self::assertCount(1, $parameter->getAttributes(SensitiveParameter::class), $name);
        }
    }

    public function testAcceptsA12MegabyteContentWithoutASizeLimit(): void
    {
        $content = str_repeat('A', 12 * 1024 * 1024);

        self::assertSame(12 * 1024 * 1024, strlen($this->image(content: $content)->content));
    }

    /**
     * @throws InvalidArgumentException when a field fails validation
     */
    private function image(
        string $content = self::CONTENT,
        string $initializationVector = self::IV,
        string $countryCode = 'DE',
        ?string $divisionCode = null,
    ): EncryptedDocumentImage {
        return new EncryptedDocumentImage(
            content: $content,
            initializationVector: $initializationVector,
            typeCode: EncryptedDocumentImageTypeCode::PAS,
            imageFormat: DocumentImageFormat::PDF,
            customerRoleType: CustomerRoleType::Receiver,
            countryCode: new CountryCode($countryCode),
            divisionCode: $divisionCode,
        );
    }
}
