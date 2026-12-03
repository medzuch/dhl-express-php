<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Exception;

/**
 * Pure mapper from an HTTP error response into a {@see DhlApiException}
 * subclass.
 *
 * Routing is by HTTP status only; the DHL-internal error code travels
 * inside the exception as `$dhlErrorCode` for callers that want to
 * branch on it. The DHL error response shape is documented in
 * `dpdhl-express-api-3.4.0_9.yaml::supermodelIoLogisticsExpressErrorResponse`.
 *
 * In practice DHL's `status` field repeats the HTTP status, and the DHL
 * code is a prefix on `detail` (e.g. `"detail": "8009: The Shipper
 * Account is invalid. ..."`, `"status": "400"`). The code is therefore
 * taken from a leading `<digits>: ` on `detail` (ignoring leading
 * whitespace, which DHL sometimes sends), falling back to
 * `status` when there is none (e.g. "Multiple problems found").
 *
 * @phpstan-type ResponseBody array<string, mixed>
 */
final class DhlErrorMapper
{
    /**
     * @param ResponseBody $body
     * @param ?int         $retryAfter Integer seconds parsed from the `Retry-After`
     *                                 header on a 429 response. Ignored for other
     *                                 status codes; pass `null` when the header was
     *                                 absent or unparsable.
     * @param ?string      $invocationId Value of the `Invocation-Id` response
     *                                   header; an empty string counts as absent.
     */
    public function map(
        int $httpStatus,
        array $body,
        ?int $retryAfter = null,
        ?string $invocationId = null,
    ): DhlApiException {
        $invocationId = $invocationId === '' ? null : $invocationId;
        $dhlErrorCode = $this->extractDhlErrorCode($body);
        $dhlMessage = $this->extractDhlMessage($body);
        $message = $this->buildExceptionMessage($httpStatus, $dhlErrorCode, $dhlMessage);

        if ($httpStatus === 429) {
            return new DhlRateLimitException(
                message: $message,
                httpStatus: $httpStatus,
                dhlErrorCode: $dhlErrorCode,
                dhlMessage: $dhlMessage,
                responseBody: $body,
                retryAfter: $retryAfter,
                invocationId: $invocationId,
            );
        }

        $class = match (true) {
            $httpStatus === 401 => DhlAuthenticationException::class,
            $httpStatus === 403 => DhlAuthorizationException::class,
            $httpStatus === 404 => DhlNotFoundException::class,
            $httpStatus === 400, $httpStatus === 422 => DhlValidationException::class,
            $httpStatus >= 500 && $httpStatus < 600 => DhlServerException::class,
            default => DhlApiException::class,
        };

        return new $class(
            message: $message,
            httpStatus: $httpStatus,
            dhlErrorCode: $dhlErrorCode,
            dhlMessage: $dhlMessage,
            responseBody: $body,
            invocationId: $invocationId,
        );
    }

    /**
     * @param ResponseBody $body
     */
    private function extractDhlErrorCode(array $body): ?string
    {
        $detail = $body['detail'] ?? null;
        if (is_string($detail) && preg_match('/^(\d+):\s/', ltrim($detail), $matches) === 1) {
            return $matches[1];
        }

        $status = $body['status'] ?? null;

        return is_string($status) ? $status : null;
    }

    /**
     * @param ResponseBody $body
     */
    private function extractDhlMessage(array $body): ?string
    {
        foreach (['detail', 'title', 'message'] as $key) {
            $value = $body[$key] ?? null;
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function buildExceptionMessage(int $httpStatus, ?string $dhlErrorCode, ?string $dhlMessage): string
    {
        $parts = ["DHL API HTTP {$httpStatus}"];

        if ($dhlErrorCode !== null) {
            $parts[] = "(code {$dhlErrorCode})";
        }

        if ($dhlMessage !== null) {
            $parts[] = ': ' . $dhlMessage;
        }

        return implode(' ', $parts);
    }
}
