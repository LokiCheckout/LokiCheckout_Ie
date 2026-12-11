import coreConfig from '@loki-checkout/config';
import merge from '@loki/util/merge';

export const THEMES = ['Magento/luma', 'Hyva/default-csp'];

export const withTheme = (config: any, theme: string, extra: any = {}) => merge(config, {...extra, theme});

export default merge(coreConfig, {
    modules: [
        'LokiCheckout_Ie',
    ],
});
