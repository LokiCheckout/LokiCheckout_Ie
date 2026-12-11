# Allow D6W Eircodes in the postcode input mask

- Date: 2026-12-11
- Status: Accepted

## Context
The Irish postcode (Eircode) fields of the shipping and billing address used the Alpine.js input mask `a99 ****`, so the second and third characters of the routing key could only be digits. Dublin 6W uses the routing key `D6W` (for example `D6W XY12`), which Magento's own Irish postcode pattern accepts. With the mask, customers in Dublin 6W could not enter their Eircode and could not complete the checkout.

## Decision
Loosen the `x-mask` field attribute of `loki-checkout.shipping.address.postcode` and `loki-checkout.billing.address.postcode` to `a** ****`. The mask still guides the format (a letter and two more characters, a space and four characters) and inserts the space, while the exact format is still checked by the client-side postcode validator and server-side by the `postcode` validator of LokiCheckout_Core, which uses Magento's postcode patterns, after the `uppercase` filter. Removing the mask altogether was rejected, because the mask gives the customer immediate formatting feedback.

## Consequences
- Backward compatibility: none.
- Templates and layout: `view/frontend/layout/loki_checkout_shipping_address_country_ie.xml` and `view/frontend/layout/loki_checkout_billing_address_country_ie.xml` change the `field_attributes` `x-mask` item from `a99 ****` to `a** ****`.
- Behavior: Eircodes with a letter in the routing key (`D6W`) can be entered. Invalid Eircodes are still rejected with the postcode format error.

## Upgrade notes
Themes or modules that override the `x-mask` of these postcode blocks for Ireland should allow letters in positions 2 and 3 as well.
