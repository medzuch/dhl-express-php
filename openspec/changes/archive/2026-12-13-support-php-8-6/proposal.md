# Proposal

## Why

PHP 8.6.0 was released on 2026-11-19. The library allows it (`"php": "^8.3"`), but nothing tests it: CI covers only 8.3 and 8.4, and the dev image runs 8.3. A trial run on 8.6 found a real incompatibility. `Money` interpolates a non-finite amount into its exception message. Since PHP 8.5, PHP warns "unexpected NAN value was coerced to string" when it does that, and the suite's `failOnWarning="true"` setting turns the warning into a failure. Callers who install the library on 8.5 or 8.6 should get a release that has been tested on those versions.

## What Changes

- Declare and verify the supported PHP range: minimum **8.3** (unchanged), tested on 8.3, 8.4, 8.5 and 8.6.
- `Money` builds its non-finite-amount message without coercing `NAN` to a string. The message text stays the same (`got NAN`, `got INF`, `got -INF`), and so does the exception type. This also fixes a failure on 8.5.
- CI runs the unit suite and PHPStan on 8.3, 8.4, 8.5 and 8.6, and runs an extra 8.3 job that runs the unit suite with the lowest dependency versions `composer.json` allows. php-cs-fixer has no release that supports 8.6 syntax yet, so CI runs the style check on 8.3–8.5 only.
- The nightly integration job moves from 8.3 to 8.6.
- The dev Docker image moves from 8.3 to **8.5**. It isn't moving to 8.6 yet: stable Xdebug (3.5.3) requires PHP below 8.6, php-cs-fixer refuses to run on 8.6, and the official 8.6 image no longer ships `pecl` or `mbstring`. Moving the image to 8.6 is a follow-up.
- `composer.json` sets `config.platform.php` to `8.3.0`, so `composer update` in a newer container still writes a lockfile that installs on 8.3.
- The guards that keep 8.4+ syntax out of the code stay as they are: PHPStan's `phpVersion: 80300` and php-cs-fixer's `@PHP83Migration`.
- Docs: the README badge and requirements, `CLAUDE.md`, `openspec/config.yaml` and the CHANGELOG state the 8.3 minimum and the versions tested.
- No public API changes and nothing breaking.

Non-goal: raising the minimum version. That's planned for around the end of 2027, when PHP 8.3 security support ends, and would be a breaking release.

## Capabilities

### New Capabilities

- `php-runtime-support`: the PHP versions the library installs and runs on, and the guarantee that it runs warning-free on each of them.

### Modified Capabilities

None. The `Money` fix keeps its observable behavior (same exception, same message) and only stops the warning PHP 8.5 and later emit, which the new capability covers.

## Impact

- **Code:** `src/ValueObject/Money.php` (message construction only).
- **Tests:** `tests/Unit/ValueObject/MoneyTest.php` asserts the message for `NAN`, `INF` and `-INF`. The CI matrix runs the whole unit suite on each supported version.
- **Tooling:** `.github/workflows/ci.yml`, `.github/workflows/integration.yml`, `.docker/Dockerfile` (which also moves from CRLF to LF line endings to match `.gitattributes`), `composer.json`. The `composer.lock` content-hash is refreshed and the locked package versions stay the same.
- **Docs:** `README.md`, `CLAUDE.md`, `openspec/config.yaml`, `CHANGELOG.md`.
- **Dependencies:** none added. Callers see no change: `"php": "^8.3"` already allows 8.4–8.6.
