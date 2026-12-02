<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Guards the JSON fixtures themselves: every file under `tests/Fixtures`
 * must decode to a JSON object, so a broken fixture fails here with its
 * path instead of surfacing as a confusing hydration assertion.
 */
final class FixturesTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__ . '/../Fixtures';

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtureFiles(): iterable
    {
        $files = glob(self::FIXTURES_DIR . '/*/*.json');
        if ($files === false) {
            $files = [];
        }
        sort($files);
        foreach ($files as $file) {
            yield substr($file, strlen(self::FIXTURES_DIR) + 1) => [$file];
        }
    }

    #[DataProvider('fixtureFiles')]
    public function testFixtureDecodesToAJsonObject(string $file): void
    {
        $contents = file_get_contents($file);
        self::assertIsString($contents);

        // Decode to objects so `{}` stays distinguishable from `[]`.
        $decoded = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);

        self::assertIsObject($decoded, "{$file} must hold a JSON object");
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function responseFixtures(): iterable
    {
        yield 'full tracking' => ['tracking/full-shipment.json', 'shipments'];
        yield 'minimal tracking' => ['tracking/minimal-shipment.json', 'shipments'];
        yield 'full create shipment' => ['shipments/create-shipment-full.json', 'shipmentDetails'];
        yield 'full service point' => ['servicepoints/full-service-point.json', 'servicePoints'];
    }

    #[DataProvider('responseFixtures')]
    public function testResponseFixtureExistsWithItsRootKey(string $relativePath, string $rootKey): void
    {
        $path = self::FIXTURES_DIR . '/' . $relativePath;
        self::assertFileExists($path);

        $contents = file_get_contents($path);
        self::assertIsString($contents);
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded);
        self::assertArrayHasKey($rootKey, $decoded);
    }
}
