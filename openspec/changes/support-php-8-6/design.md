# Design

## Context

See proposal.md (Why). This change touches no DHL domain code, so it cites no `specs/dhl/` sources: no enum value, field constraint or error code changes. Before writing this design I tried each part on throwaway containers built from the official images (2026-12-13):

| Probe | Result |
|---|---|
| Unit suite on `php:8.6-cli` (+ mbstring) | 1166 pass, 1 PHP warning: `Money.php:25` "unexpected NAN value was coerced to string" (`MoneyTest::testRejectsNan`) |
| `"{$nan}"` on 8.3 / 8.5 / 8.6 | 8.3 silent; 8.5 and 8.6 warn. `INF`/`-INF` coerce silently on all three |
| PHPStan `src/` (max) and `tests/` (6) on 8.6 | both clean |
| php-cs-fixer 3.95.1 (locked) and 3.95.33 (latest) on 8.6 | both refuse: "supports PHP syntax only up to PHP 8.5" unless `Config::setUnsupportedPhpVersionAllowed(true)` |
| `php:8.6-cli` image | no `pecl`, no `mbstring` (PHPUnit requires `ext-mbstring`; `src/` uses no `mb_*`) |
| Xdebug on 8.6 | 3.5.3 requires `php <8.6`; only 3.6.0alpha1 installs (via PIE) |
| `php:8.5-cli` image | has `pecl` and `mbstring`, so the current Dockerfile works with only the `FROM` line changed |
| `--prefer-lowest` on 8.3 | unit suite passes (1166); PHPStan 2.1.0 reports 4 errors on `src/` and 39 on `tests/`, all from the older analyser version |
| PHPStan `phpVersion: 80300`, run on 8.6 | rejects property hooks and the pipe operator; does **not** flag `array_find()` |

## Goals / Non-Goals

**Goals:**
- Every supported minor runs in CI on every PR. CI stays the source of truth for "supported".
- The dev environment uses a newer PHP than the minimum without letting newer features into `src/`.

**Non-Goals:**
- Running the dev image on 8.6 (follow-up, see Open Questions).
- Coverage in CI (unchanged: `coverage: none`).
- Testing PHP 9 or nightly builds.

## Decisions

### D1. CI matrix: four versions plus one lowest-deps job, with style checked once per supported tool range
`php: [8.3, 8.4, 8.5, 8.6]` with `dependencies: [locked]`, plus `include: {php: 8.3, dependencies: lowest}`.
- **locked** jobs run `composer install`, PHPUnit (Unit), PHPStan on `src/` and `tests/`, and php-cs-fixer. php-cs-fixer is skipped on 8.6 (`if: matrix.php != '8.6'`) until a release supports it. The style result doesn't depend on the PHP version, so checking it on 8.3–8.5 loses nothing.
- **lowest** runs `composer update --prefer-lowest --prefer-stable`, then the unit suite only. It checks that our runtime constraints (`psr/*`, `php-http/discovery`) work at their floors. PHPStan is left out because `--prefer-lowest` also downgrades PHPStan and its extensions. Their findings at 2.1.0 differ from the locked version, so they would be noise rather than a signal about what callers get.
- *Alternative:* allow unsupported PHP in `.php-cs-fixer.php` so the style check runs on 8.6 too. Rejected: the tool's own warning says it may change code incorrectly, and running it once more catches nothing new.

### D2. Dev image on 8.5, not 8.6
`FROM php:8.5-cli`. The rest of the Dockerfile stays as it is (pecl Xdebug 3.5.3, built-in mbstring). The image runs a newer PHP than the minimum, which catches runtime deprecations locally, and every tool still works.
- *Alternative:* 8.6 now, with Xdebug 3.6.0alpha1 through PIE, `docker-php-ext-install mbstring` and `setUnsupportedPhpVersionAllowed(true)`. The user chose 8.5: three workarounds in a dev image cost more than having the newest PHP locally, because CI already covers 8.6.
- The Dockerfile in the index has CRLF line endings, which `.gitattributes` (`eol=lf`) is meant to prevent. Editing it normalizes it to LF, and the commit says so.

### D3. Pin Composer's platform to 8.3.0
`config.platform.php = "8.3.0"`. Composer then resolves the lockfile as if it were running on 8.3, whatever PHP the container runs. Without the pin, `composer update` in the 8.5 image could lock a package that requires 8.4+, which would break the 8.3 CI job and `composer install` for 8.3 contributors. Callers aren't affected: `config` isn't inherited by dependents. The lockfile's content-hash must be refreshed (`composer update --lock`), with no change to the locked versions.

### D4. How the 8.3 floor is guarded (two layers)
1. PHPStan `phpVersion: 80300` (already set) parses as 8.3, so newer **syntax** fails on every job and locally.
2. The 8.3 CI jobs fail on newer **standard functions**: PHPStan reports an unknown function, and PHPUnit errors if a test reaches the call. PHPStan running on 8.5 or 8.6 does not flag these (see probe), so a local `make analyse` in the 8.5 image won't catch `array_find()`. `CLAUDE.md` says this explicitly instead of claiming the config enforces it.
- *Alternative:* add `phpstan/phpstan-deprecation-rules` or a custom function blocklist. Rejected for now: the 8.3 CI job already covers it at no cost.

### D5. `Money`: map non-finite values to their literal names
Build the message with an explicit mapping (`is_nan` → `NAN`, `> 0` → `INF`, otherwise `-INF`) instead of interpolating the float. It produces the exact text PHP's interpolation produced on 8.3, so the message is byte-identical across versions. The test asserts the full message for all three values. Running it on 8.5 or 8.6 with `failOnWarning="true"` proves no warning is emitted. The 8.5 dev image (D2) reproduces the failure locally, so the test can be watched failing before the fix.
- *Alternative:* `var_export($amount, true)`. Rejected: its output for non-finite floats has changed between PHP versions before, and an explicit mapping is clearer.

### D6. Nightly integration on 8.6
The sandbox run exercises the real HTTP stack (Guzzle, discovery) on the newest runtime. The 8.3 floor already gets full unit coverage on every PR.

## Risks / Trade-offs

- [php-cs-fixer gains 8.6 support and nobody re-enables it on 8.6] → Harmless (D1). A comment on the `if:` names the condition for removing it.
- [The lowest-deps job breaks when the lowest version of a runtime dependency is withdrawn or turns out incompatible] → That is exactly the signal the job exists for; the fix is raising the constraint floor in `composer.json`.
- [PHP 8.6 adds more warnings in code paths the unit suite doesn't reach] → Coverage is ≥90% on `src/`. The nightly integration job on 8.6 covers the HTTP paths.
- [Contributors run `composer update` without the platform pin, on an old checkout] → Not an issue once D3 merges; the pin lives in `composer.json`.
- [The dev image lags CI by one version] → Accepted (D2). The tooling for 8.6 isn't ready.

## Migration Plan

No caller migration. Merge, then confirm all five CI jobs pass and the next nightly integration run passes on 8.6. Rollback is a revert. Nothing is published until a release is tagged.

## Open Questions

- When Xdebug 3.6.0 stable and a php-cs-fixer release with 8.6 support are out, move the dev image to 8.6 (switch to PIE for Xdebug, add `mbstring`) and drop the 8.6 style-check skip. That's a separate follow-up change; it doesn't affect these specs or tasks.
