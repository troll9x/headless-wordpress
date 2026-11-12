import { expect, test } from '@playwright/test';

test('English introduction renders CMS content and switches to its Vietnamese counterpart', async ({ page }) => {
  const response = await page.goto('/en/introduction', { waitUntil: 'domcontentloaded' });
  expect(response?.status()).toBe(200);
  const main = page.locator('main');
  await expect(main.getByRole('heading', { level: 1 })).toHaveText(/Introduction to\s*Thuyloi University/);
  await expect(main).toContainText('The predecessor of Thuyloi University');
  await expect(main).toContainText('In 1979');
  await expect(main).toContainText('Ho Chi Minh Order (2004)');
  await expect(main).not.toContainText('[ux_');
  await expect(main).not.toContainText('Từ năm 2024');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await page.locator('label.lang-ios-texttoggle').click();
  await expect(page).toHaveURL(/\/gioi-thieu\/?$/);
  await expect(main).toContainText('Tiền thân của Trường');
  await expect(page.locator('html')).toHaveAttribute('lang', 'vi');
});

test('missing paths render the 404 language and homepage link matching the URL', async ({ page, request }) => {
  for (const [path, lang, title, home] of [
    ['/en/localization-missing-999999999', 'en', 'Page Not Found', '/en'],
    ['/localization-missing-999999999', 'vi', 'Không tìm thấy trang', '/'],
  ]) {
    const response = await request.get(path);
    expect(response.status()).toBe(404);
    expect(await response.text()).toContain(title);
    await page.goto(path, { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: title, exact: true })).toBeVisible();
    await expect(page.locator('html')).toHaveAttribute('lang', lang);
    await expect(page.getByRole('link', { name: lang === 'en' ? 'Go to homepage' : 'Về trang chủ', exact: true })).toHaveAttribute('href', home);
  }
});
