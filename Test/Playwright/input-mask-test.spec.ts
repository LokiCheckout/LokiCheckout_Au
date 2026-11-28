import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import config, {themes, withTheme} from './config/config';
import {switchCountry} from './helpers/au-objects';

const expectations = [
    {input: '2000AB123', expected: '2000'},
    {input: '12345', expected: '1234'},
    {input: '08', expected: '08'},
];

test.describe('LokiCheckout_Au postcode mask', () => {
    for (const theme of themes) {
        for (const expectation of expectations) {
            test(`should mask "${expectation.input}" to "${expectation.expected}" (${theme.name})`, async ({page, context}) => {
                await setupCheckout(page, context, withTheme(config, theme));
                await switchCountry(page, 'shipping', 'AU');

                const postcodeField = new Field(page, 'shipping.postcode');
                await postcodeField.getLocator().clear();
                await postcodeField.getLocator().pressSequentially(expectation.input);
                await expect(postcodeField.getLocator()).toHaveValue(expectation.expected);
            });
        }
    }
});
