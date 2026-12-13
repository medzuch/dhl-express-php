# Tasks

Branch: `chore/php-8.6-support`. It already holds uncommitted edits from before this change was proposed: the CI matrix, `FROM php:8.6-cli`, the composer platform pin, the integration job on 8.6, and README/CLAUDE.md wording. Several of them don't match the design. The tasks below set each file to its final state; check every one against the design rather than assuming it's done. TDD per CLAUDE.md: test first, then implementation.

## 1. Dev environment

- [x] 1.1 Set `.docker/Dockerfile` to `FROM php:8.5-cli` (D2), keeping the pecl Xdebug install and LF line endings, then rebuild and recreate the container; verify with `docker compose exec -T app php -v` (8.5.x), `php -m` listing `xdebug` and `mbstring`, and `git ls-files --eol .docker/Dockerfile` showing `w/lf`
- [x] 1.2 Keep `config.platform.php: "8.3.0"` in `composer.json` (D3) and refresh the lock hash with `composer update --lock` inside the container; verify with `composer validate --strict` and `git diff composer.lock` showing no locked package version changed (expected: `content-hash`, the new `platform-overrides` block, and Composer-binary metadata such as `plugin-api-version`)

## 2. Warning-free `Money` on PHP 8.5+

- [x] 2.1 Write the failing tests first: in `MoneyTest`, assert the full message `Money amount must be a finite number; got NAN.` for `\NAN`, and the messages ending in `got INF.` and `got -INF.` for `\INF` and `-\INF`; verify `MoneyTest::testRejectsNan` fails on the 8.5 dev image because of the "unexpected NAN value was coerced to string" warning (`failOnWarning`)
- [x] 2.2 Change `Money::__construct()` to build the message from an explicit NAN / INF / -INF mapping instead of interpolating the float (D5); verify `MoneyTest` passes on the 8.5 dev image with no warnings, and passes on PHP 8.3 (`docker run --rm -v "$PWD":/app -w /app php:8.3-cli ./vendor/bin/phpunit tests/Unit/ValueObject/MoneyTest.php`)
- [x] 2.3 Run the whole unit suite on the 8.5 dev image (`docker compose exec -T app ./vendor/bin/phpunit --testsuite Unit --exclude-group integration --no-coverage`); verify that it passes with zero warnings, notices and deprecations

## 3. CI

- [x] 3.1 Rewrite `.github/workflows/ci.yml` per D1: matrix `php: [8.3, 8.4, 8.5, 8.6]` × `dependencies: [locked]` plus `include` `{php: 8.3, dependencies: lowest}`. Locked jobs run `composer install`, PHPUnit, PHPStan on src and tests, and php-cs-fixer, with php-cs-fixer skipped on 8.6 (the `if:` comment names "php-cs-fixer supports PHP 8.6" as the condition for removing it). The lowest job runs `composer update --prefer-lowest --prefer-stable` and PHPUnit only. Verify with a YAML parse (`python3 -I -c 'import yaml,sys; yaml.safe_load(open(sys.argv[1]))' .github/workflows/ci.yml`) and, after pushing, with all five jobs green on the PR
- [x] 3.2 Set `.github/workflows/integration.yml` to PHP 8.6 (D6); verify with a YAML parse, and with the integration suite passing on PHP 8.6. Verified locally in a `php:8.6-cli` container against the sandbox (23 tests, 1 PII test skipped, no warnings): the dispatched run on the branch was skipped because the repository has no `DHL_ACCOUNT_NUMBER` variable or DHL secrets

## 4. Docs and project instructions

- [x] 4.1 README: the intro says "PHP 8.3+", the badge reads 8.3+ and tested up to 8.6, and Requirements lists the tested versions; verify by rendering the badge URL and reading the Requirements section
- [x] 4.2 `CLAUDE.md`: the intro states minimum 8.3, tested up to 8.6. The code-style rule says to use only 8.3 syntax and functions, that the dev image runs 8.5, and the two guard layers from D4 (PHPStan `phpVersion` catches syntax; the 8.3 CI jobs catch newer functions such as `array_find()`), without claiming that config alone enforces it. Verify by reading the diff against D4
- [x] 4.3 `openspec/config.yaml` `context`: the same minimum/tested wording as `CLAUDE.md` (the file says to keep them in sync); verify with `openspec validate --all --strict`
- [x] 4.4 CHANGELOG: add an `## [Unreleased]` section listing the supported/tested PHP versions under **Changed** and the `Money` warning on PHP 8.5+ under **Fixed**; verify by reading the section

## 5. Integration check

- [x] 5.1 Run `make check` equivalents inside the 8.5 dev container (PHPUnit Unit suite, PHPStan level max on src and level 6 on tests, php-cs-fixer dry-run), plus PHPUnit with coverage, checking line coverage on `src/` is ≥90%; verify that all pass
- [x] 5.2 Run the unit suite and PHPStan on PHP 8.6 (a throwaway `php:8.6-cli` image with `mbstring`) and on PHP 8.3; verify that both pass with zero warnings before pushing

## Workflow follow-up

- Commit with Conventional Commits (`fix:` for `Money`, `chore:` or `ci:` for tooling, `docs:` for docs), open the PR, and confirm the five CI jobs plus the dispatched integration run pass.
- After merge, archive the change (`/opsx:archive`), which creates `openspec/specs/php-runtime-support/spec.md`.
- The nightly integration job skips until the repository has the `DHL_ACCOUNT_NUMBER` variable and the `DHL_API_KEY` / `DHL_API_SECRET` secrets. The repository owner adds them; it was re-enabled on 2026-12-13 after GitHub disabled it for inactivity.
- Follow-up change once Xdebug 3.6.0 stable and a php-cs-fixer release that supports 8.6 are out: move the dev image to 8.6 and drop the 8.6 style-check skip (design, Open Questions).
