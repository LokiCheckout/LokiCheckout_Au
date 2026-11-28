import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import {billingConfig, themes, withTheme} from './config/config';
import {
    expectAustralianFields,
    expectNoAustralianFields,
    getShippingAsBillingCheckbox,
    switchCountry,
    waitForLokiAjax,
} from './helpers/au-objects';

test.describe('LokiCheckout_Au billing address', () => {
    for (const theme of themes) {
        test(`should apply Australian fields to the billing address only (${theme.name})`, async ({page, context}) => {
            await setupCheckout(page, context, withTheme(billingConfig, theme));
            await switchCountry(page, 'shipping', 'US');

            const checkbox = getShippingAsBillingCheckbox(page);
            await expect(checkbox).toBeChecked();
            await waitForLokiAjax(page, () => checkbox.uncheck());
            await expect(new Field(page, 'billing.country_id').getLocator()).toBeVisible();

            await switchCountry(page, 'billing', 'AU');
            await expectAustralianFields(page, 'billing');
            await expectNoAustralianFields(page, 'shipping');

            const postcodeField = new Field(page, 'billing.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('3000XY9');
            await expect(postcodeField.getLocator()).toHaveValue('3000');
        });
    }
});
