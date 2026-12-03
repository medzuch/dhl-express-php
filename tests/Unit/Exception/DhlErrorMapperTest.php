<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Tests\Unit\Exception;

use Medzuch\DhlExpress\Exception\DhlApiException;
use Medzuch\DhlExpress\Exception\DhlAuthenticationException;
use Medzuch\DhlExpress\Exception\DhlAuthorizationException;
use Medzuch\DhlExpress\Exception\DhlErrorMapper;
use Medzuch\DhlExpress\Exception\DhlNotFoundException;
use Medzuch\DhlExpress\Exception\DhlRateLimitException;
use Medzuch\DhlExpress\Exception\DhlServerException;
use Medzuch\DhlExpress\Exception\DhlValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DhlErrorMapperTest extends TestCase
{
    /**
     * @return iterable<string, array{int, class-string<DhlApiException>}>
     */
    public static function statusToExceptionProvider(): iterable
    {
        yield 'auth 401' => [401, DhlAuthenticationException::class];
        yield 'auth 403' => [403, DhlAuthorizationException::class];
        yield 'validation 400' => [400, DhlValidationException::class];
        yield 'validation 422' => [422, DhlValidationException::class];
        yield 'not found 404' => [404, DhlNotFoundException::class];
        yield 'rate limit 429' => [429, DhlRateLimitException::class];
        yield 'server 500' => [500, DhlServerException::class];
        yield 'server 502' => [502, DhlServerException::class];
        yield 'server 503' => [503, DhlServerException::class];
        yield 'unmapped 418' => [418, DhlApiException::class];
        yield 'unmapped 409' => [409, DhlApiException::class];
    }

    /**
     * @param class-string<DhlApiException> $expectedClass
     */
    #[DataProvider('statusToExceptionProvider')]
    public function testRoutesByHttpStatus(int $status, string $expectedClass): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map($status, []);

        self::assertInstanceOf($expectedClass, $exception);
        self::assertSame($status, $exception->httpStatus);
    }

    /**
     * @param class-string<DhlApiException> $expectedClass
     */
    #[DataProvider('statusToExceptionProvider')]
    public function testCarriesTheInvocationIdForEveryStatus(int $status, string $expectedClass): void
    {
        $exception = (new DhlErrorMapper())->map($status, [], invocationId: '3f2c1a9e-7b44-4c1e-9d2a-0f5e6b7c8d9a');

        self::assertInstanceOf($expectedClass, $exception);
        self::assertSame('3f2c1a9e-7b44-4c1e-9d2a-0f5e6b7c8d9a', $exception->invocationId);
    }

    /**
     * @param class-string<DhlApiException> $expectedClass
     */
    #[DataProvider('statusToExceptionProvider')]
    public function testInvocationIdIsNullWhenAbsent(int $status, string $expectedClass): void
    {
        $exception = (new DhlErrorMapper())->map($status, []);

        self::assertInstanceOf($expectedClass, $exception);
        self::assertNull($exception->invocationId);
    }

    public function testEmptyInvocationIdIsTreatedAsAbsent(): void
    {
        self::assertNull((new DhlErrorMapper())->map(500, [], invocationId: '')->invocationId);
    }

    public function testRateLimitKeepsRetryAfterAlongsideTheInvocationId(): void
    {
        $exception = (new DhlErrorMapper())->map(429, [], 30, 'abc-123');

        self::assertInstanceOf(DhlRateLimitException::class, $exception);
        self::assertSame(30, $exception->retryAfter);
        self::assertSame('abc-123', $exception->invocationId);
    }

    public function testFallbackForUnmappedStatusReturnsBaseDhlApiException(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(418, []);

        // Fallback must not be one of the specialized subclasses.
        self::assertNotInstanceOf(DhlAuthenticationException::class, $exception);
        self::assertNotInstanceOf(DhlAuthorizationException::class, $exception);
        self::assertNotInstanceOf(DhlValidationException::class, $exception);
        self::assertNotInstanceOf(DhlNotFoundException::class, $exception);
        self::assertNotInstanceOf(DhlRateLimitException::class, $exception);
        self::assertNotInstanceOf(DhlServerException::class, $exception);
        self::assertSame(DhlApiException::class, $exception::class);
    }

    public function testCarriesDhlErrorCodeAndMessageFromResponseBody(): void
    {
        $body = [
            'instance' => '/expressapi/shipments',
            'detail' => '#/customerDetails/shipperDetails: required key [countryCode] not found',
            'title' => 'Validation error',
            'message' => 'Unprocessable Entity',
            'status' => '998',
        ];

        $mapper = new DhlErrorMapper();
        $exception = $mapper->map(422, $body);

        self::assertSame(422, $exception->httpStatus);
        self::assertSame('998', $exception->dhlErrorCode);
        self::assertSame(
            '#/customerDetails/shipperDetails: required key [countryCode] not found',
            $exception->dhlMessage,
        );
        self::assertSame($body, $exception->responseBody);
    }

    public function testFallsBackToTitleWhenDetailIsMissing(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(400, ['title' => 'Validation error', 'status' => '998']);

        self::assertSame('Validation error', $exception->dhlMessage);
    }

    public function testFallsBackToMessageWhenDetailAndTitleAreMissing(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(400, ['message' => 'Unprocessable Entity']);

        self::assertSame('Unprocessable Entity', $exception->dhlMessage);
    }

    public function testRateLimitCarriesRetryAfterFromMapperCall(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(429, ['detail' => 'Too many requests'], 30);

        self::assertInstanceOf(DhlRateLimitException::class, $exception);
        self::assertSame(30, $exception->retryAfter);
    }

    public function testRateLimitRetryAfterIsNullWhenNotProvided(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(429, []);

        self::assertInstanceOf(DhlRateLimitException::class, $exception);
        self::assertNull($exception->retryAfter);
    }

    public function testHandlesEmptyBodyGracefully(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(500, []);

        self::assertNull($exception->dhlErrorCode);
        self::assertNull($exception->dhlMessage);
        self::assertSame([], $exception->responseBody);
    }

    public function testExceptionMessageIncludesStatusAndDhlDetail(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(422, [
            'detail' => 'required key [countryCode] not found',
            'status' => '998',
        ]);

        self::assertStringContainsString('422', $exception->getMessage());
        self::assertStringContainsString('998', $exception->getMessage());
        self::assertStringContainsString('required key [countryCode] not found', $exception->getMessage());
    }

    public function testTakesTheDhlErrorCodeFromTheDetailPrefix(): void
    {
        // Real sandbox body: `status` repeats the HTTP status, DHL's code prefixes `detail`.
        $body = [
            'instance' => '/expressapi/shipments?validateDataOnly=true',
            'detail' => '8009: The Shipper Account is invalid. Account is not IMP enabled.',
            'title' => 'Bad request',
            'message' => 'Bad request',
            'status' => '400',
        ];

        $exception = (new DhlErrorMapper())->map(400, $body);

        self::assertInstanceOf(DhlValidationException::class, $exception);
        self::assertSame('8009', $exception->dhlErrorCode);
        self::assertSame(400, $exception->httpStatus);
        self::assertSame($body['detail'], $exception->dhlMessage);
    }

    public function testDetailPrefixWinsEvenWithoutAStatus(): void
    {
        $exception = (new DhlErrorMapper())->map(422, ['detail' => '7172: Upload PII document image is not allowed for your username.']);

        self::assertSame('7172', $exception->dhlErrorCode);
    }

    public function testFindsTheCodePrefixAfterLeadingWhitespace(): void
    {
        // The 3.4.0 spec's pickup 404 example has a leading space on `detail`.
        $exception = (new DhlErrorMapper())->map(422, ['detail' => ' 7172: Upload PII document image is not allowed.', 'status' => '422']);

        self::assertSame('7172', $exception->dhlErrorCode);
    }

    public function testTakesTheCodeFromTheDetailOfASpecStyle500Body(): void
    {
        // 3.4.0 spec 500 examples carry `code` instead of `status`, with the DHL code on `detail`.
        $exception = (new DhlErrorMapper())->map(500, [
            'instance' => '/expressapi/rates',
            'detail' => '999: Process failure occurred. Process ID associated for that transaction (1234567890)',
            'title' => 'Internal Server Error',
            'message' => 'Internal Server Error',
            'code' => '500',
        ]);

        self::assertInstanceOf(DhlServerException::class, $exception);
        self::assertSame('999', $exception->dhlErrorCode);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function detailsWithoutACodePrefix(): iterable
    {
        yield 'multiple problems' => ['Multiple problems found, see Additional Details'];
        yield 'time without a space after the colon' => ['12:30 cutoff passed'];
        yield 'number without a colon' => ['2 problems found'];
        yield 'code later in the text' => ['Error 8009: account invalid'];
    }

    #[DataProvider('detailsWithoutACodePrefix')]
    public function testFallsBackToStatusWhenTheDetailHasNoCodePrefix(string $detail): void
    {
        $exception = (new DhlErrorMapper())->map(422, ['detail' => $detail, 'status' => '422']);

        self::assertSame('422', $exception->dhlErrorCode);
    }

    public function testIgnoresNonStringStatusInBody(): void
    {
        $mapper = new DhlErrorMapper();

        $exception = $mapper->map(400, ['status' => 998]);

        self::assertNull($exception->dhlErrorCode);
    }
}
