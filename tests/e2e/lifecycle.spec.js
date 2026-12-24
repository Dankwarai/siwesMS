const { test, expect } = require('@playwright/test');
const { readFile } = require('node:fs/promises');

// Creates records and accounts, so it only runs against a disposable database.
// E2E_MAIL_LOG is the storage/logs/mail.log of the application under test.
const mailLog = process.env.E2E_MAIL_LOG;
test.skip(!process.env.E2E_BASE_URL || !mailLog, 'Use a disposable demo database with the log mail driver');
test.use({ actionTimeout: 4000, navigationTimeout: 8000 });
test.describe.configure({ mode: 'serial', retries: 0, timeout: 30000 });

const run = Date.now().toString(36);
const day = offset => new Date(Date.now() + offset * 86400000).toISOString().slice(0, 10);
const passwords = { admin: 'Admin@2026', manager1: 'Manager@2026', student1: 'Student@2026' };

const person = (key, first) => ({
  first_name: first, last_name: `Lifecycle${run}`, email: `${key}.${run}@example.test`,
  phone: '08012345678', institution: 'Test Polytechnic', course: 'Computer Science',
  matric_no: `LC/${key}/${run}`, siwes_start_date: day(-90), siwes_end_date: day(-1),
});
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');
const graduate = person('grad', 'Grace');
const unverified = person('unv', 'Uma');
const refused = person('ref', 'Remi');

async function signIn(browser, username, password = passwords[username]) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto('/login');
  await page.fill('#login', username);
  await page.fill('#password', password);
  await page.click('button[type="submit"]');
  await page.waitForURL(url => !url.pathname.endsWith('/login'));
  if (page.url().includes('/change-password')) {
    const next = `Changed-${run}-9`;
    await page.fill('#current_password', password);
    await page.fill('#password', next);
    await page.fill('#password_confirmation', next);
    await page.locator('form[action$="/change-password"] button[type="submit"]').click();
    await page.waitForURL('**/dashboard');
    passwords[username] = next;
  }
  return page;
}

async function register(browser, data) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto('/register');
  for (const [name, value] of Object.entries(data)) await page.fill(`#${name}`, value);
  if (await page.locator('[name=photo]').count()) await page.setInputFiles('[name=photo]', { name: 'me.png', mimeType: 'image/png', buffer: png });
  await page.locator('form[action$="/register"] button[type="submit"]').click();
  await page.waitForURL('**/register/thanks');
  return page;
}

async function mailTo(address, pattern) {
  const entries = (await readFile(mailLog, 'utf8')).split(/^(?=\[\d{4}-)/m);
  const match = entries.filter(e => e.includes(`To: ${address} `)).map(e => e.match(pattern)).filter(Boolean).pop();
  expect(match, `mail to ${address} matching ${pattern}`).toBeTruthy();
  return match[1];
}

async function applicationId(page, data) {
  await page.goto(`/admin/applications?search=${encodeURIComponent(data.email)}`);
  return page.locator('tr[data-app-id]', { hasText: data.matric_no }).first().getAttribute('data-app-id');
}

async function post(page, path, form) {
  const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
  return page.request.post(path, { form: { csrf_token, ...form }, maxRedirects: 0 });
}

let admin;
let manager;
let student;
let studentId;
let photoUrl;

test.beforeAll(async ({ browser }) => {
  admin = await signIn(browser, 'admin');
  manager = await signIn(browser, 'manager1');
});

test('applicant registers and verifies their email', async ({ browser }) => {
  const page = await register(browser, graduate);
  await page.goto(await mailTo(graduate.email, /visit: (\S+)/));
  await expect(page.locator('body')).toContainText('Email Verified!');
  await page.reload();
  await expect(page.locator('body')).toContainText('Email Verified!');
});

test('unverified application cannot be approved', async ({ browser }) => {
  await register(browser, unverified);
  const id = await applicationId(admin, unverified);
  const response = await post(admin, `/admin/applications/${id}/approve`, { batch_id: '1', manager_id: '1' });
  expect((await response.json()).success).toBe(false);
});

test('rejected application cannot be approved afterwards', async ({ browser }) => {
  const page = await register(browser, refused);
  await page.goto(await mailTo(refused.email, /visit: (\S+)/));
  const id = await applicationId(admin, refused);
  expect((await (await post(admin, `/admin/applications/${id}/reject`, { reason: 'Test' })).json()).success).toBe(true);
  const response = await post(admin, `/admin/applications/${id}/approve`, { batch_id: '1', manager_id: '1' });
  expect((await response.json()).success).toBe(false);
});

test('admin approves from the application page', async () => {
  const id = await applicationId(admin, graduate);
  expect((await post(manager, `/admin/applications/${id}/approve`, { batch_id: '1', manager_id: '1' })).status()).toBe(403);
  await admin.goto(`/admin/applications/${id}`);
  const photo = admin.getByAltText('Applicant photo');
  await expect.poll(() => photo.evaluate(img => img.naturalWidth)).toBe(1);
  photoUrl = await photo.getAttribute('src');
  expect((await manager.request.get(photoUrl)).status()).toBe(403);
  await admin.getByRole('button', { name: /approve/i }).first().click();
  await admin.selectOption('#approve_batch_id', '1');
  await admin.selectOption('#approve_manager_id', '1');
  const reply = admin.waitForResponse(`**/admin/applications/${id}/approve`);
  await admin.click('#approveSubmitBtn');
  const result = await (await reply).json();
  expect(result).toMatchObject({ success: true });
  studentId = String(result.student_id);
  const again = await (await post(admin, `/admin/applications/${id}/approve`, { batch_id: '1', manager_id: '1' })).json();
  expect(again.success).toBe(false);
  const rejected = await (await post(admin, `/admin/applications/${id}/reject`, { reason: 'Too late' })).json();
  expect(rejected.success).toBe(false);
});

test('a deleted student can apply again and gets their login back', async ({ browser }) => {
  const back = person('back', 'Bola');
  const enrol = async () => {
    const page = await register(browser, back);
    await page.goto(await mailTo(back.email, /visit: (\S+)/));
    const id = await applicationId(admin, back);
    const reply = await (await post(admin, `/admin/applications/${id}/approve`, { batch_id: '1', manager_id: '1' })).json();
    expect(reply).toMatchObject({ success: true });
    return { id: reply.student_id, username: await mailTo(back.email, /Username: (\S+)/) };
  };
  const first = await enrol();
  await post(admin, `/students/${first.id}/delete`, {});
  const second = await enrol();
  expect(second.id).not.toBe(first.id);
  expect(second.username).toBe(first.username);
  const page = await signIn(browser, second.username, await mailTo(back.email, /Initial Password: (\S+)/));
  await page.goto('/dashboard');
  await expect(page.locator('body')).toContainText(back.last_name);
});

test('student signs in with the emailed credentials', async ({ browser }) => {
  const username = await mailTo(graduate.email, /Username: (\S+)/);
  student = await signIn(browser, username, await mailTo(graduate.email, /Initial Password: (\S+)/));
  await student.goto('/dashboard');
  await expect(student.locator('body')).toContainText(graduate.last_name);
  expect((await student.request.get(photoUrl)).status()).toBe(200);
  expect((await manager.request.get(photoUrl)).status()).toBe(200);
});

test('manager records attendance, progress and an assessment score', async () => {
  await manager.goto(`/attendance/record?batch_id=1&date=${day(-2)}`);
  await manager.check(`input[name="status[${studentId}]"][value="present"]`);
  await manager.locator('form[method="POST"][action$="/attendance/record"] button[type="submit"]').click();
  await manager.waitForURL('**/attendance?**');

  await manager.goto('/progress/record');
  await manager.selectOption('select[name="student_id"]', studentId);
  const pick = async name => {
    const option = manager.locator(`select[name="${name}"] option:not([value=""])`).first();
    await expect(option).toBeAttached();
    await manager.selectOption(`select[name="${name}"]`, await option.getAttribute('value'));
  };
  await pick('subject_id');
  await pick('module_id');
  await pick('topic_id');
  await manager.selectOption('select[name="progress_status"]', 'completed');
  await manager.locator('form:has(select[name="progress_status"]) button[type="submit"]').click();
  await manager.waitForURL('**/progress');

  await admin.goto('/assessments/create');
  await admin.fill('input[name="title"]', `Final ${run}`);
  await admin.selectOption('select[name="subject_id"]', '1');
  await admin.fill('input[name="assessment_date"]', day(-2));
  await admin.fill('input[name="due_date"]', day(-1));
  await admin.locator('form:has(input[name="max_score"]) button[type="submit"]').click();
  await admin.waitForURL(/assessments\/\d+$/);
  const path = new URL(admin.url()).pathname;
  await manager.goto(`${path}/score`);
  await manager.fill(`input[name="score[${studentId}]"]`, '85');
  await manager.locator('form[action$="/score"] button[type="submit"]').last().click();
  await manager.waitForURL(`**${path}`);
  await expect(manager.locator('tr', { hasText: graduate.last_name })).toContainText('85');
});

test('certificate waits for completion, then the student downloads their own', async ({ browser }) => {
  const issue = () => post(admin, '/certificates', { student_id: studentId, issue_date: day(0) });
  expect((await issue()).headers().location).toMatch(/certificates\/issue$/);

  await admin.goto(`/students/${studentId}/edit`);
  await admin.selectOption('select[name="training_status"]', 'completed');
  await admin.locator('form:has(select[name="training_status"]) button[type="submit"]').click();
  await admin.waitForURL(`**/students/${studentId}`);

  await admin.goto('/certificates/issue');
  await admin.selectOption('select[name="student_id"]', studentId);
  await admin.locator('form[action$="/certificates"] button[type="submit"]').click();
  await admin.waitForURL('**/certificates');
  expect((await issue()).headers().location).toMatch(/certificates\/issue$/);

  await student.goto('/dashboard');
  const link = student.locator('a[href*="/my-certificates/"]').first();
  await expect(link).toBeVisible();
  const href = new URL(await link.getAttribute('href'), student.url()).pathname;
  const pdf = await student.request.get(href);
  expect(pdf.headers()['content-type']).toContain('application/pdf');
  expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-');
  expect((await student.request.get(`${href}?format=png`)).headers()['content-type']).toContain('image/png');

  const other = await signIn(browser, 'student1');
  expect((await other.request.get(href)).status()).toBe(404);
});
