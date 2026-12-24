const { test, expect } = require('@playwright/test');
const { readFile } = require('node:fs/promises');
const { login } = require('./helpers');

test.skip(!process.env.E2E_BASE_URL, 'Use the disposable demo database');

test('student can download only their own issued record', async ({ page }) => {
  await login(page, 'student1', 'Student@2026');
  await expect(page.locator('a[href$="/my-certificates/1"]')).toBeVisible();
  const file = await page.request.get('/my-certificates/1');
  expect(file.headers()['content-type']).toContain('application/pdf');
  expect((await page.request.get('/my-certificates/2')).status()).toBe(404);
  expect((await page.request.get('/certificates')).status()).toBe(403);
});

test('template editor and preview load without script errors', async ({ page }) => {
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await login(page, 'admin', 'Admin@2026');
  await page.goto('/certificates/template');
  await expect(page.locator('#templatePreview')).toHaveJSProperty('naturalWidth', 982);
  await page.locator('#fieldList [data-field="start_date"] .edit-field').click();
  await expect(page.locator('#fieldModal')).toBeVisible();
  const saved = page.waitForResponse('**/template/update-fields');
  await page.locator('#fieldForm button[type="submit"]').click();
  expect((await (await saved).json()).success).toBe(true);
  await page.route('**/preview-render', async route => {
    await new Promise(resolve => setTimeout(resolve, 600));
    await route.continue();
  });
  await page.goto('/certificates/template/preview');
  await expect(page.locator('.certificate-placeholder')).toBeVisible();
  await expect(page.locator('#previewImage')).toBeVisible();
  await expect(page.locator('.certificate-placeholder')).toBeHidden();
  await page.locator('#studentSelect').selectOption('1');
  await expect(page.locator('#downloadOne')).toBeVisible();
  await expect(page.locator('#previewImage')).toBeVisible();
  await page.locator('#studentSearch').fill('no-such-record-xyz');
  await expect(page.locator('#previewStatus')).toContainText('Select a student');
  expect(errors).toEqual([]);
});

test('active student cannot be issued or exported', async ({ page }) => {
  await login(page, 'admin', 'Admin@2026');
  const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
  const form = { student_id: '3', csrf_token, issue_date: '2026-04-30' };
  const issue = await page.request.post('/certificates', { form, maxRedirects: 0 });
  expect(issue.headers().location).toMatch(/certificates\/issue$/);
  const file = await page.request.post('/certificates/template/generate', { form });
  expect(file.status()).toBe(422);
});

test('completed student receives one certificate and ZIP contains both records', async ({ page }) => {
  test.skip(!process.env.E2E_COMPLETED_FIXTURE, 'Requires the completed placement fixture');
  await login(page, 'admin', 'Admin@2026');
  const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
  const form = { csrf_token, student_id: '2', issue_date: '2025-05-01' };
  const issue = await page.request.post('/certificates', { form, maxRedirects: 0 });
  expect(issue.headers().location).toMatch(/certificates$/);
  const duplicate = await page.request.post('/certificates', { form, maxRedirects: 0 });
  expect(duplicate.headers().location).toMatch(/certificates\/issue$/);
  await page.goto('/certificates/template/preview');
  await page.selectOption('#bulkStudentSelect', ['1', '2']);
  for (const format of ['pdf', 'png']) {
    const event = page.waitForEvent('download');
    await page.locator('#bulkDownload button[value=' + format + ']').click();
    const download = await event;
    expect(download.suggestedFilename()).toMatch(/\.zip$/);
    const bytes = await readFile(await download.path());
    expect(bytes.toString().slice(0, 2)).toBe('PK');
    expect(bytes.readUInt16LE(bytes.length - 12)).toBe(2);
    expect(bytes.includes(Buffer.from('SIW-CERT-2025-0002.' + format))).toBe(true);
  }

  const png = async id => {
    const response = await page.request.get('/certificates/' + id + '/pdf?format=png');
    expect(response.headers()['content-type']).toContain('image/png');
    return response.body();
  };
  const original = await png(2);
  const legacy = await png(1);
  await page.goto('/certificates/template');
  await page.locator('#fieldList [data-field="start_date"] .edit-field').click();
  await page.fill('#fieldX', '380');
  const saved = page.waitForResponse('**/template/update-fields');
  await page.locator('#fieldForm button[type="submit"]').click();
  expect((await (await saved).json()).success).toBe(true);
  expect((await png(1)).equals(legacy)).toBe(false);
  expect((await png(2)).equals(original)).toBe(true);
});

test('slow sidebar navigation shows and clears the skeleton', async ({ page }) => {
  await login(page, 'admin', 'Admin@2026');
  await page.route('**/certificates', async route => {
    await new Promise(resolve => setTimeout(resolve, 850));
    await route.continue();
  });
  await page.evaluate(() => {
    const skeleton = document.querySelector("#pageSkeleton");
    new MutationObserver(() => {
      if (skeleton.offsetHeight) sessionStorage.setItem("skeletonShown", "yes");
    }).observe(skeleton.parentElement, { attributes: true });
  });
  await page.locator('a.nav-link[href$="/certificates"]').first().click();
  await expect(page).toHaveURL("/certificates");
  expect(await page.evaluate(() => sessionStorage.getItem("skeletonShown"))).toBe("yes");
  await expect(page.locator('#pageSkeleton')).toBeHidden();
});
