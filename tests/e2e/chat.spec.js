const { test, expect } = require('@playwright/test');
const { login } = require('./helpers');

// Writes to the disposable demo database prepared by tests/fixtures.
test.skip(!process.env.E2E_BASE_URL, 'Requires a disposable server');

const run = Date.now().toString(36);
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');

async function as(browser, user, password) {
  const page = await (await browser.newContext()).newPage();
  page.problems = [];
  page.on('pageerror', e => page.problems.push(e.message));
  page.on('response', r => { if (r.url().includes('/chat') && r.status() >= 400) page.problems.push(`${r.status()} ${r.url()}`); });
  await login(page, user, password);
  return page;
}
const call = (page, path, fields = {}) => page.evaluate(async ([path, fields]) => {
  const body = new URLSearchParams({ ...fields, csrf_token: window.SIWESMS.csrfToken });
  const r = await fetch(path, { method: 'POST', body });
  return { status: r.status, body: await r.json().catch(() => null) };
}, [path, fields]);
const send = async (page, text) => {
  await page.fill('#message-input', text);
  await page.press('#message-input', 'Enter');
  await expect(page.locator('#messages-list')).toContainText(text);
};

test('student and manager exchange messages and files', async ({ browser }) => {
  const student = await as(browser, 'student1', 'Student@2026');
  const manager = await as(browser, 'manager1', 'Manager@2026');
  await student.goto('/chat');
  await student.click('#new-chat-btn');
  await student.fill('#new-chat-search', 'a');
  const found = student.locator('#user-search-results .user-search-item');
  await expect(found.filter({ hasText: '@manager1' })).toHaveCount(1);
  await expect(found.filter({ hasText: '@manager2' })).toHaveCount(0);
  await expect(found.filter({ hasText: '@student' })).toHaveCount(0);
  await found.filter({ hasText: '@manager1' }).click();
  await student.waitForURL('**/chat?conversation=*');
  const id = new URL(student.url()).searchParams.get('conversation');
  await send(student, `Hello ${run}`);

  await manager.goto('/chat');
  await manager.locator(`.conversation-item[data-conv-id="${id}"]`).click();
  await expect(manager.locator('#messages-list')).toContainText(`Hello ${run}`);
  await send(manager, `Reply ${run}`);
  await expect(student.locator('#messages-list')).toContainText(`Reply ${run}`);

  await manager.setInputFiles('#file-input', { name: 'chart.png', mimeType: 'image/png', buffer: png });
  await manager.click('#send-btn');
  const image = student.getByAltText('chart.png');
  await expect.poll(() => image.evaluate(img => img.naturalWidth).catch(() => 0)).toBe(1);
  await manager.setInputFiles('#file-input', { name: 'plan.txt', mimeType: 'text/plain', buffer: Buffer.from('Week plan') });
  await manager.click('#send-btn');
  const file = student.locator('#messages-list a', { hasText: 'plan.txt' });
  expect(await (await student.request.get(await file.getAttribute('href'))).text()).toBe('Week plan');

  // Names and messages are shown as text, never run
  // (sent as a raw request, because browsers encode quotes in file names)
  const token = await manager.evaluate(() => window.SIWESMS.csrfToken);
  const part = (name, value) => `--b\r\nContent-Disposition: form-data; name="${name}"\r\n\r\n${value}\r\n`;
  const sent = await manager.request.post(`/chat/send/${id}`, {
    headers: { 'Content-Type': 'multipart/form-data; boundary=b' },
    data: Buffer.concat([
      Buffer.from(part('type', 'image') + part('content', '<img src=x onerror=window.hacked=1>') + part('csrf_token', token)
        + '--b\r\nContent-Disposition: form-data; name="file"; filename="x\\" onload=\\"window.hacked=1.png"\r\nContent-Type: image/png\r\n\r\n'),
      png, Buffer.from('\r\n--b--\r\n'),
    ]),
  });
  expect((await sent.json()).success).toBe(true);
  await expect(student.locator('#messages-list img[alt*="onload"], #messages-list img[onload]')).toHaveCount(1);
  await expect(student.locator('#messages-list img[onload], #messages-list img[onerror]')).toHaveCount(0);
  await student.waitForTimeout(300);
  expect(await student.evaluate(() => window.hacked)).toBeUndefined();

  // Outsiders see neither the conversation nor its files
  const outsider = await as(browser, 'instructor1', 'Instructor@2026');
  expect((await outsider.request.get(`/chat/messages/${id}`)).status()).toBe(404);
  expect((await outsider.request.get(await file.getAttribute('href'))).status()).toBe(403);
  expect((await call(outsider, `/chat/send/${id}`, { content: 'x' })).status).toBe(404);
  expect((await call(outsider, `/chat/typing/${id}`)).status).toBe(404);

  // Pin, then unpin
  for (const pinned of [true, false]) {
    await student.click('#conv-info-btn');
    await student.locator('#pin-conv').setChecked(pinned);
    await student.waitForTimeout(400);
    const reply = await (await student.request.get(`/chat/messages/${id}`)).json();
    expect(reply.conversation.is_pinned).toBe(pinned);
    await student.locator('#conv-info-modal button[aria-label=Close]').click();
  }
  student.once('dialog', d => d.accept());
  await student.locator('.message.own .message-bubble').first().click({ button: 'right' });
  await student.locator('#message-context-menu [data-action=delete]').click();
  await expect(student.locator('#messages-list')).not.toContainText(`Hello ${run}`);
  expect([...student.problems, ...manager.problems]).toEqual([]);
});

test('groups can be created, and people who are removed lose access', async ({ browser }) => {
  const admin = await as(browser, 'admin', 'Admin@2026');
  const manager = await as(browser, 'manager1', 'Manager@2026');
  await admin.goto('/chat');
  await admin.click('#new-chat-btn');
  await admin.getByRole('button', { name: 'Create Group Chat' }).click();
  await admin.fill('#group_title', `Group ${run}`);
  for (const user of ['manager1', 'instructor1']) {
    await admin.fill('#group-user-search', user);
    await admin.locator('#group-user-results .user-search-item', { hasText: `@${user}` }).click();
  }
  await expect(admin.locator('#selected-users > span')).toHaveCount(2);
  await admin.click('#create-group-form button[type=submit]');
  await admin.waitForURL('**/chat?conversation=*');
  const id = new URL(admin.url()).searchParams.get('conversation');
  await send(admin, `Welcome ${run}`);
  expect((await manager.request.get(`/chat/messages/${id}`)).status()).toBe(200);

  await admin.click('#conv-info-btn');
  admin.once('dialog', d => d.accept());
  await admin.locator('#conv-info-content .flex', { hasText: '@manager1' }).getByTitle('Remove').click();
  await expect(admin.locator('#conv-info-content')).not.toContainText('@manager1');
  expect((await manager.request.get(`/chat/messages/${id}`)).status()).toBe(404);
  expect(admin.problems).toEqual([]);
});

test('students cannot message people outside their training', async ({ browser }) => {
  const student = await as(browser, 'student1', 'Student@2026');
  for (const user of ['10', '4']) { // another student, another manager
    expect((await call(student, '/chat/start-direct', { user_id: user })).status).toBe(404);
  }
  const users = await (await student.request.get('/chat/search-users?q=a')).json();
  expect(users.users.length).toBeGreaterThan(0);
  expect(Object.keys(users.users[0])).not.toContain('email');
});
