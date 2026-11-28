import {test} from '@loki/test';
import {setupCheckout} from '@loki/setup-checkout';
import config, {themes, withTheme} from './config/config';
import {expectAustralianFields, expectNoAustralianFields, switchCountry} from './helpers/au-objects';

test.describe('LokiCheckout_Au country switch', () => {
    for (const theme of themes) {
        test(`should show Australian labels and placeholders only for Australia (${theme.name})`, async ({page, context}) => {
            await setupCheckout(page, context, withTheme(config, theme));

            for (const country of ['US', 'AU', 'DE', 'AU', 'US']) {
                await switchCountry(page, 'shipping', country);
                if (country === 'AU') {
                    await expectAustralianFields(page, 'shipping');
                } else {
                    await expectNoAustralianFields(page, 'shipping');
                }
            }
        });
    }
});
