# DHL Express PHP Library — Claude Instructions

A standalone, framework-agnostic PHP library (minimum 8.3, tested up to 8.6) wrapping the DHL Express MyDHL API 3.4.0.

- **Package:** `medzuch/dhl-express-php`
- **Namespace:** `Medzuch\DhlExpress`
- **License:** MIT
- **Repo:** github.com/medzuch/dhl-express-php

## Read first

DHL official documentation (precedence order — primary first):
1. **Reference data workbook:** `specs/dhl/ExpressReferenceData_2026-10-25.xlsx` — machine-readable dump from DHL's Reference Data API. **Authoritative source for value lists** (enums, codes, error messages).
2. OpenAPI spec: `specs/dhl/dpdhl-express-api-3.4.0_9.yaml` (MyDHL API 3.4.0) — authoritative for request/response shapes and field constraints.
3. Reference data guide: `specs/dhl/MyDHL API Reference data guide (3.4.0).pdf` — narrative reference; useful for context, but secondary to the workbook.

When the three sources disagree on a code, keep it if at least two of them list it, and note the sources in the enum case's docblock (e.g. `PackageTypeCode::CE1`, `PackageReferenceTypeCode::AAJ`). Run `php tools/check-enums-against-workbook.php` after updating the workbook to list enum drift.

Historical (3.2.2-era, kept for reference only — do not cite in new code): `specs/dhl/dhl_reference_data.xlsx`, `specs/dhl/dhl_openapi.yaml`, `specs/dhl/dhl_reference.pdf`.

ALWAYS cross-reference the current files when generating enums, DTOs, or error mappings. When the xlsx and the PDF disagree, the xlsx wins (subject to the two-of-three rule above).

## Hard rules — apply to every change

### Code style
- PHP 8.3 syntax and standard functions only, with `declare(strict_types=1);` at the top of every file. Don't use 8.4+ features (property hooks, asymmetric visibility, the pipe operator, `array_find()`, etc.) until the minimum is raised.
    - The dev image runs PHP 8.5 and CI tests 8.3–8.6, so a newer PHP doesn't stop you using newer features by accident. PHPStan's `phpVersion: 80300` catches newer **syntax** locally and in CI. Newer **functions** like `array_find()` are caught only by the PHP 8.3 CI jobs, not by a local `make analyse`.
    - `composer.json`'s `config.platform.php: 8.3.0` keeps `composer update` in the newer container from locking packages that need PHP 8.4+.
- PSR-12 enforced via `php-cs-fixer` (config: `.php-cs-fixer.php`)
- PHPStan **level max** clean — no `mixed` unless truly unavoidable
- All public methods have full type declarations and docblocks
- `final` classes by default; only non-final when designed for extension

### Type design
- DTOs: `final readonly class` with constructor property promotion + named arguments
- Value Objects: self-validating, immutable, throw on invalid input
- Enums: PHP 8.1+ backed string enums (string-backed unless DHL uses ints)
- Never use raw arrays for API request/response data — always typed DTOs
- Never use static methods (untestable, can't mock)

### Architecture
- **No framework dependencies** — pure library, usable from Symfony/Laravel/standalone
- `DhlClient` is a facade that delegates — never implements business logic
- One `*Api` class per DHL domain (TrackingApi, ShipmentApi, PickupApi, etc.)
- Code against `Psr\Http\Client\ClientInterface` (PSR-18) and `Psr\Http\Message\RequestFactoryInterface` (PSR-17) — never Guzzle types directly; Guzzle is the default implementation only
- Builders for deeply-nested requests (CreateShipmentBuilder, RateRequestBuilder)

### Error handling
- **Never leak Guzzle exceptions** — always wrap in `DhlException` hierarchy
- Map both HTTP status codes AND DHL error codes to specific exceptions
- The raw DHL error code is always carried on `DhlApiException::$dhlErrorCode`. The full canonical list (~660 unique codes) lives in `ExpressReferenceData_2026-10-25.xlsx#returnStatusMessage`; we curate a `DhlErrorCode` enum on demand for codes callers want to branch on (e.g. `9001`, `7012`, `422`)

### Naming
- Mirror DHL's own terminology exactly — `Shipment`, `Piece`, `Waybill`, `ServicePoint`, `Pickup`, `Incoterm`, `EPOD`
- No abbreviations in public API — `getTrackingStatus()` not `getTrkStatus()`
- Use ubiquitous language from `specs/dhl/` reference materials

### Testing (TDD)
- **Write the test first**, then implementation
- Unit tests use mocked HTTP via `php-http/mock-client`
- Integration tests hit real sandbox (`https://express.api.dhl.com/mydhlapi/test`)
- Integration tests skipped unless `DHL_API_KEY` env var is set
- Target: ≥90% line coverage on `src/`
- JSON fixtures in `tests/Fixtures/` per domain

## Workflow

### Make targets
```
make up             # start containers
make down           # stop containers
make build          # rebuild image
make install        # composer install
make test               # phpunit unit suite only (integration excluded by default)
make test-integration   # phpunit integration suite (requires DHL_API_KEY)
make analyse            # phpstan analyse src/ (level max)
make analyse-tests  # phpstan analyse tests/ (level 6)
make analyse-all    # phpstan analyse src/ + tests/
make cs-fix         # fix code style via php-cs-fixer
make cs-check       # check style without modifying (dry-run)
make check          # test + analyse-all + cs-check
make shell          # enter container shell
```

### Git
- **Conventional Commits** format for ALL commit messages
    - `feat:` new feature
    - `fix:` bug fix
    - `chore:` tooling/maintenance
    - `docs:` documentation
    - `test:` test additions/changes
    - `refactor:` code restructure without behavior change
- Branch off `main`, merge via PR
- LF line endings everywhere — `.gitattributes` enforces this

## Critical reminders

1. **TDD strict** — never write implementation before its test
2. **PHPStan level max** from day one, not "later"
3. **Cross-reference DHL docs** in `specs/dhl/` for any enum value, error code, or DTO field — do not invent values
4. **Conventional Commits** — every commit message
5. **No framework code** in the library — keep it pure PHP
6. **DHL terminology** — match their docs exactly, do not invent your own names
