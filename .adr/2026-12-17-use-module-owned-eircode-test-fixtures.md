# Use module-owned Eircode integration test setup

- Date: 2026-12-17
- Status: Accepted

## Context
`IrishPostcodeComponentTest` inherited a test case from Loki Checkout Core. Core excludes its `Test/` directory from release archives, so the Eircode suite could not load when Composer installed Core from an archive.

## Decision
Use PHPUnit and Magento's cart fixture directly. Share cart setup between the Eircode validator and layout tests through `CheckoutCartTrait`, and exercise the checkout components, validator, and repository dispatcher through their runtime classes. Leave Core's release packaging unchanged.

## Consequences
- The tests retain their coverage of shipping and billing postcode validation, uppercase normalization, and rejection of invalid input.
- Laminas HTTP is declared as a development dependency for setting the AJAX request header in the tests.
- No production behavior, configuration, or API changes.
