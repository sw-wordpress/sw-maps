import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';
import { authFile, PLUGIN_PAGE } from '../support/env';

test.use({ storageState: authFile('administrator') });

async function setDue(page: Page, due: boolean): Promise<void> {
  await page.route('**/wp-admin/plugins.php', async (route) => {
    const response = await route.fetch();
    const html = await response.text();
    expect(html).toMatch(/"due":(?:true|false)/);
    await route.fulfill({ response, body: html.replace(/"due":(?:true|false)/, `"due":${due}`) });
  });
}

test('manual release check stays in the native plugin list and sends one request', async ({
  page,
}) => {
  const requests: URLSearchParams[] = [];
  await setDue(page, false);
  let finishCheck!: () => void;
  const pending = new Promise<void>((resolve) => {
    finishCheck = resolve;
  });
  await page.route('**/wp-admin/admin-ajax.php', async (route) => {
    const body = new URLSearchParams(route.request().postData() ?? '');
    if (body.get('action') !== 'swmap_check_github_updates') {
      await route.continue();
      return;
    }
    requests.push(body);
    await pending;
    await route.fulfill({
      json: { success: true, data: { message: 'Verified metadata', status: 'Just checked' } },
    });
  });
  await page.goto(PLUGIN_PAGE);
  const check = page.locator('#swmap-verified-updates-check');
  await expect(check).toHaveCount(0);
  await page.goto('/wp-admin/plugins.php');
  await expect(check).toBeVisible();
  expect(requests).toHaveLength(0);
  try {
    await check.click();
    await expect(check).toBeDisabled();
    await expect(page.locator('#swmap-verified-updates-result')).toBeVisible();
  } finally {
    finishCheck();
  }
  await expect(check).toBeEnabled();
  await expect(page.locator('#swmap-verified-updates-result')).toHaveText('Verified metadata');
  await expect(page.locator('#swmap-verified-updates-status')).toHaveText('Just checked');
  await expect(page).toHaveURL(/\/wp-admin\/plugins\.php$/);
  expect(requests).toHaveLength(1);
  expect(requests[0]?.get('manual')).toBe('1');
  expect(requests[0]?.get('nonce')).toBeTruthy();
});

test('one due background check runs after load and updates the plugin row', async ({ page }) => {
  const requests: URLSearchParams[] = [];
  await setDue(page, true);
  await page.route('**/wp-admin/admin-ajax.php', async (route) => {
    const body = new URLSearchParams(route.request().postData() ?? '');
    if (body.get('action') !== 'swmap_check_github_updates') {
      await route.continue();
      return;
    }
    requests.push(body);
    expect(await page.evaluate(() => document.readyState)).toBe('complete');
    await route.fulfill({ json: { success: true, data: { status: 'Background check complete' } } });
  });
  await page.goto('/wp-admin/plugins.php');
  await expect(page.locator('#swmap-verified-updates-status')).toHaveText(
    'Background check complete',
  );
  await expect(page.locator('#swmap-verified-updates-result')).toBeHidden();
  await expect(page).toHaveURL(/\/wp-admin\/plugins\.php$/);
  expect(requests).toHaveLength(1);
  expect(requests[0]?.get('manual')).toBe('0');
  expect(requests[0]?.get('nonce')).toBeTruthy();
});
