# api-error-reporting Specification

## Purpose

Defines the diagnostic information the library attaches to DHL API errors so callers can handle them and escalate them to DHL support.

## Requirements

### Requirement: API exceptions carry the DHL invocation ID
Every exception raised for a DHL error response SHALL expose the value of the `Invocation-Id` response header, or no value when the header is absent.

#### Scenario: Header present
- **WHEN** DHL answers 422 with header `Invocation-Id: 3f2c...`
- **THEN** the raised validation exception exposes invocation ID `3f2c...`

#### Scenario: Header absent
- **WHEN** DHL answers 500 without an `Invocation-Id` header
- **THEN** the raised server exception exposes no invocation ID

#### Scenario: Header case
- **WHEN** DHL sends the header as `invocation-id`
- **THEN** the exception still exposes its value

### Requirement: API exceptions carry DHL's error code
Every exception raised for a DHL error response SHALL expose DHL's error code. When the error detail begins with a numeric code followed by a colon, that code SHALL be exposed; otherwise the `status` value of the error body SHALL be exposed. The HTTP status SHALL remain available separately.

#### Scenario: Code prefixed on the detail
- **WHEN** DHL answers 400 with detail `8009: The Shipper Account is invalid. ...` and status `400`
- **THEN** the raised validation exception exposes DHL error code `8009` and HTTP status 400

#### Scenario: Leading whitespace before the code
- **WHEN** DHL answers 422 with detail ` 7172: Upload PII document image is not allowed ...`
- **THEN** the raised validation exception exposes DHL error code `7172`

#### Scenario: Detail without a code
- **WHEN** DHL answers 422 with detail `Multiple problems found, see Additional Details` and status `422`
- **THEN** the raised validation exception exposes DHL error code `422`

#### Scenario: Empty error body
- **WHEN** DHL answers 500 with an empty body
- **THEN** the raised server exception exposes no DHL error code
