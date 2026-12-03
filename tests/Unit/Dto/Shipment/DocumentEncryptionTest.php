<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Dto\Shipment;

use InvalidArgumentException;
use Medzuch\DhlExpress\Dto\Shipment\DocumentEncryption;
use Medzuch\DhlExpress\Enum\EncryptionAlgorithm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionParameter;
use SensitiveParameter;

final class DocumentEncryptionTest extends TestCase
{
    private const KEY = 'F6vRXjCSAyB5PcmiKFAaIQ==';

    private const KEY_ID = 'a73689aa-90a7-4af7-8585-f842b68e87e3';

    public function testSerializesAlgorithmKeyAndKeyId(): void
    {
        $encryption = new DocumentEncryption(symmetricKey: self::KEY, keyId: self::KEY_ID);

        self::assertSame(
            ['algorithm' => 'aes-256-cbc', 'symmetricKey' => self::KEY, 'keyId' => self::KEY_ID],
            $encryption->toArray(),
        );
    }

    public function testAlgorithmDefaultsToAes256Cbc(): void
    {
        $encryption = new DocumentEncryption(symmetricKey: self::KEY, keyId: self::KEY_ID);

        self::assertSame(EncryptionAlgorithm::Aes256Cbc, $encryption->algorithm);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function emptyFields(): iterable
    {
        yield 'empty symmetric key' => ['', self::KEY_ID, 'symmetricKey'];
        yield 'blank symmetric key' => ['   ', self::KEY_ID, 'symmetricKey'];
        yield 'empty key id' => [self::KEY, '', 'keyId'];
        yield 'blank key id' => [self::KEY, '  ', 'keyId'];
    }

    #[DataProvider('emptyFields')]
    public function testRejectsEmptyFields(string $symmetricKey, string $keyId, string $field): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($field);

        new DocumentEncryption(symmetricKey: $symmetricKey, keyId: $keyId);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function paddedFields(): iterable
    {
        yield 'symmetric key with trailing newline' => [self::KEY . "\n", self::KEY_ID, 'symmetricKey'];
        yield 'symmetric key with leading space' => [' ' . self::KEY, self::KEY_ID, 'symmetricKey'];
        yield 'key id with trailing newline' => [self::KEY, self::KEY_ID . "\n", 'keyId'];
    }

    #[DataProvider('paddedFields')]
    public function testRejectsLeadingOrTrailingWhitespaceWithoutEchoingTheValue(
        string $symmetricKey,
        string $keyId,
        string $field,
    ): void {
        try {
            new DocumentEncryption(symmetricKey: $symmetricKey, keyId: $keyId);
            self::fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString($field, $e->getMessage());
            self::assertStringContainsString('whitespace', $e->getMessage());
            self::assertStringNotContainsString(self::KEY, $e->getMessage());
        }
    }

    public function testExceptionMessageDoesNotEchoTheSymmetricKey(): void
    {
        try {
            new DocumentEncryption(symmetricKey: self::KEY, keyId: '');
            self::fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            self::assertStringNotContainsString(self::KEY, $e->getMessage());
        }
    }

    public function testSymmetricKeyIsRedactedFromStackTraces(): void
    {
        $parameter = new ReflectionParameter([DocumentEncryption::class, '__construct'], 'symmetricKey');

        self::assertCount(1, $parameter->getAttributes(SensitiveParameter::class));
    }
}
