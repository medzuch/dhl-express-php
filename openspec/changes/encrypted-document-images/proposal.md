# Proposal

## Why

MyDHL API 3.4.0 lets onboarded customers send identity documents (passport, national ID, driver licence, organisation registration) as encrypted PII document images. They can be sent with Create Shipment or uploaded afterwards. Customs brokers increasingly ask for these documents, and today callers of this library have no typed way to send them.

## What Changes

- Create Shipment accepts up to 10 encrypted document images plus the `encryption` parameters (algorithm, base64 symmetric key, key ID) needed to decrypt them.
- Upload Image accepts encrypted document images and encryption parameters. It now accepts plain document images, encrypted ones, or both, instead of requiring plain images.
- The library carries ciphertext the caller has already produced. It does not encrypt, hold keys, or add a crypto dependency.
- **BREAKING** (minor): `UploadImageRequest` no longer requires a non-empty `documentImages` list. Callers passing only plain images are unaffected; the constructor shape changes because the new arguments are optional named arguments. A request with no images of either kind is now rejected before sending.
- **BREAKING** (behavior): API exceptions expose DHL's error code (e.g. `8009`, `7172`), read from the error detail. Previously they exposed the HTTP status that DHL repeats in the body's `status` field, so the PII error codes this change relies on never reached callers.

## Capabilities

### New Capabilities

- `shipment-document-images`: Sending plain and encrypted (PII) document images with a new shipment or to an existing one, including the encryption metadata DHL needs.

### Modified Capabilities

- `api-error-reporting` (introduced by `complete-response-hydration`): exceptions carry DHL's error code from the error detail.

## Impact

- **Code:** new DTOs `EncryptedDocumentImage` and `DocumentEncryption`; new enums for the PII document type (`DLI`, `NID`, `ORD`, `PAS`), the customer role type, and the encryption algorithm (`aes-256-cbc`). Updated: `CreateShipmentRequest`, `CreateShipmentBuilder`, `UploadImageRequest`, `DhlErrorMapper`.
- **Tests:** DTO, builder and `ShipmentApi` upload unit tests, plus fixtures. Integration tests are skipped unless the sandbox account is PII-onboarded. The existing 8009 Create Shipment integration test asserts the parsed error code.
- **Docs:** README section on encrypted document images, CHANGELOG.
- **Dependencies:** none. **Ordering:** requires `adopt-mydhl-api-3-4-0` (x-version 3.4.0). Archive after `complete-response-hydration`, which creates the `api-error-reporting` main spec.
