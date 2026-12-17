import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import ieConfig, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing, switchCountry} from './helpers/ireland';

for (const theme of THEMES) {
    test.describe(`eircode (${theme})`, function () {
        test.beforeEach(async function ({page, context}) {
            await skipIfThemeIsMissing(page, test, theme);
            await setupCheckout(page, context, withTheme(ieConfig, theme));
            await switchCountry(page, 'shipping', 'IE');
        });

        test('should accept a Dublin 6W Eircode', async function ({page}) {
            const postcodeField = new Field(page, 'shipping.postcode');
            const messages = page.locator('#loki-checkout-shipping-address-postcode-messages');

            await expect(postcodeField.getLabelLocator()).toHaveText(/^\s*Eircode\s*\*?\s*$/);
            await expect(postcodeField.getLocator()).toHaveAttribute('placeholder', 'D02 AF30');

            await postcodeField.fill('D6WXY12');
            await expect(postcodeField.getLocator()).toHaveValue('D6W XY12');
            await expect(postcodeField.getLocator()).not.toHaveAttribute('aria-invalid', 'true');
            await expect(messages).toHaveCount(0);
        });

        test('should accept a regular Eircode', async function ({page}) {
            const postcodeField = new Field(page, 'shipping.postcode');
            const messages = page.locator('#loki-checkout-shipping-address-postcode-messages');

            await postcodeField.fill('A65F4E2');
            await expect(postcodeField.getLocator()).toHaveValue('A65 F4E2');
            await expect(postcodeField.getLocator()).not.toHaveAttribute('aria-invalid', 'true');
            await expect(messages).toHaveCount(0);
        });

        test('should reject an invalid Eircode', async function ({page}) {
            await page.reload();
            const postcodeField = new Field(page, 'shipping.postcode');
            const messages = page.locator('#loki-checkout-shipping-address-postcode-messages');

            await expect(postcodeField.getLabelLocator()).toHaveText(/^\s*Eircode\s*\*?\s*$/);
            await postcodeField.fill('B123456');
            await expect(postcodeField.getLocator()).toHaveValue('B12 3456');
            await expect(postcodeField.getLocator()).toHaveAttribute('aria-invalid', 'true');
            await expect(messages).toBeVisible();
        });
    });
}
