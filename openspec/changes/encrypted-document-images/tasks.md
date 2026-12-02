# Tasks

Prerequisite: `adopt-mydhl-api-3-4-0` is merged. TDD per CLAUDE.md: test first, then implementation.

## 1. Enums and DTOs

- [x] 1.1 Add enums `EncryptedDocumentImageTypeCode`, `CustomerRoleType` and `EncryptionAlgorithm` with spec-sourced docblocks; verify with `tryFrom` tests covering every value
- [x] 1.2 Add the `DocumentEncryption` DTO (algorithm defaulting to aes-256-cbc, non-empty symmetricKey and keyId); verify with `DocumentEncryptionTest` (serialization, empty-field rejection, no secret in exception message)
- [x] 1.3 Add the `EncryptedDocumentImage` DTO (required fields, 2-letter country code via the existing `CountryCode` VO, division code 2–35); verify with `EncryptedDocumentImageTest` (serialization, each invalid field, no content/IV in exception message)

## 2. Create Shipment

- [x] 2.1 `CreateShipmentRequest`: add `encryptedDocumentImages` and `?DocumentEncryption $encryption`, serialized only when present, with the constructor images ⇔ encryption check; verify with `CreateShipmentRequestTest` cases for none, both, and each mismatch
- [x] 2.2 `CreateShipmentBuilder`: add `withEncryptedDocumentImage()` and `withDocumentEncryption()`, with `build()` checks for the ≤ 10 limit and images ⇔ encryption; verify with builder tests for 1, 10, 11 images and each mismatch, reported alongside other errors

## 3. Upload Image

- [x] 3.1 `UploadImageRequest`: make `documentImages` default to `[]`, add `encryptedDocumentImages` and `?DocumentEncryption`, and enforce at least one image, ≤ 10 encrypted, and images ⇔ encryption; verify with `UploadImageRequestTest` for plain-only, encrypted-only, both, none, and mismatch
- [x] 3.2 Assert the `ShipmentApi::uploadImage()` payload for the encrypted-only and mixed cases; verify with `ShipmentApiUploadGetTest` JSON body assertions

## 4. DHL error codes

- [x] 4.1 `DhlErrorMapper`: take `dhlErrorCode` from a leading `<digits>: ` prefix on `detail`, falling back to `status`; verify with `DhlErrorMapperTest` cases for a prefixed detail, an unprefixed detail, and an empty body
- [x] 4.2 Tighten the sandbox 8009 assertions in `ShipmentApiIntegrationTest` to `dhlErrorCode === '8009'`; verify with the integration suite

## 5. Documentation

- [x] 5.1 Add a README section "Encrypted (PII) document images" with a builder example, a note that DHL onboarding is required, and a note that the library does not encrypt; verify the snippet compiles against the API (php -l on extracted snippet)
- [x] 5.2 Add a README "PII upload troubleshooting" table for errors 7171–7181 (cause and remedy per code, e.g. 7172 → contact DHL for onboarding; 7174 → key expired, request a new key pair); verify each code from the 3.4.0 reference data guide appears exactly once
- [x] 5.3 Add `ShipmentApiUploadGetTest` cases where a mocked 4xx in DHL's real body shape (`detail: "7172: …"`, `status: "422"`, and likewise 7180) raises an exception exposing that `dhlErrorCode`, and a 12 MB encrypted image is accepted client-side; verify both tests pass
- [x] 5.4 Add CHANGELOG entries under `[Unreleased]` (0.5.0) listing the new DTOs/enums, the `UploadImageRequest` default change, and the **BREAKING** `dhlErrorCode` change with a migration line; verify the entries exist

## 6. Integration

- [x] 6.1 Add an opt-in integration test (skipped unless `DHL_API_KEY` and `DHL_PII_ENABLED` are set) uploading one encrypted image to a sandbox shipment; verify it is skipped by default and `make check` is green with ≥ 90% coverage on `src/`

## Workflow follow-up

- Archive after release.
