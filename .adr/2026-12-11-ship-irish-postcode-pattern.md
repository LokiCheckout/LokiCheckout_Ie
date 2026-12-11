# Ship the Irish postcode (Eircode) pattern

- Date: 2026-12-11
- Status: Accepted

## Context
The `postcode` validator of LokiCheckout_Core (`LokiCheckout\Core\Validator\Component\PostcodeFormatValidator`) and the client-side postcode validator use Magento's postcode patterns from `zip_codes.xml`. If a country has no pattern, the validator accepts any value. Magento added a pattern for Ireland (`IE`) only in Magento 2.4.9 (`magento/module-directory` 100.4.9). On Magento 2.4.8 and older, the checkout accepted any Eircode, including invalid ones such as `B12 3456`.

## Decision
Add `etc/zip_codes.xml` to this module with the same `IE` pattern as Magento 2.4.9 (`pattern_1`, example `A65 F4E2`). The pattern accepts Eircodes with a letter followed by two digits, or the Dublin 6W routing key `D6W`, followed by an optional space and four characters. The code id is the same as Magento's, so on Magento 2.4.9 and newer the entries merge into one pattern instead of adding a duplicate. `Magento_Directory` is added to the module sequence so that this file is merged after Magento's own. Skipping the tests on older Magento versions was rejected, because shops on these versions would keep accepting invalid Eircodes.

## Consequences
- Backward compatibility: none.
- Configuration, DB schema, DI, events, API: new `etc/zip_codes.xml` with a pattern for `IE`. `etc/module.xml` now has `Magento_Directory` in its sequence, and `composer.json` requires `magento/module-directory`.
- Behavior: on Magento 2.4.8 and older, invalid Eircodes are now rejected on the server and in the browser with the error `needs to be in the format "A65 F4E2"`. On Magento 2.4.9 and newer, nothing changes.

## Upgrade notes
Modules that define their own `IE` pattern with the id `pattern_1` in `zip_codes.xml` override this pattern or are overridden by it, depending on module load order.
