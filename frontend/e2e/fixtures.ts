import { expect, test as base } from '@playwright/test';

export const test = base.extend({
  page: async ({ page }, providePage, testInfo) => {
    const browserErrors: string[] = [];

    page.on('console', (message) => {
      if (message.type() === 'error') {
        browserErrors.push(`[console] ${message.text()}`);
      }
    });
    page.on('pageerror', (error) => {
      browserErrors.push(`[pageerror] ${error.message}`);
    });

    await providePage(page);

    if (browserErrors.length > 0) {
      await testInfo.attach('browser-errors', {
        body: browserErrors.join('\n'),
        contentType: 'text/plain',
      });
    }

    expect(browserErrors, `Errores inesperados del navegador:\n${browserErrors.join('\n')}`).toHaveLength(0);
  },
});

export { expect };
