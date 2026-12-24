const { test, expect } = require('@playwright/test');
const { login } = require('./helpers');

// These checks write to the disposable demo database prepared by tests/fixtures.
test.skip(!process.env.E2E_BASE_URL, 'Requires a disposable server');

test('optional blanks and invalid dates never cause a server error', async ({ page }) => {
  await login(page, 'admin', 'Admin@2026');
  const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
  const submit = async (path, form) => {
    const response = await page.request.post(path, { form: { csrf_token, ...form }, maxRedirects: 0 });
    expect(response.status(), path).toBe(302);
    await page.goto(response.headers().location);
    return (await page.locator('main').innerText()) + (await page.locator('[data-flash]').evaluateAll(all => all.map(el => el.dataset.message).join('\n')));
  };

  // Two students without an email: neither gets a login, and both are saved.
  const student = { first_name: 'No', batch_id: '1', primary_manager_id: '1', training_status: 'active', email: '' };
  for (const last_name of ['Mailone', 'Mailtwo']) {
    const text = await submit('/students', { ...student, last_name });
    expect(page.url()).toMatch(/\/students\/\d+$/);
    expect(text).toContain(last_name);
    expect(text).not.toContain('Login credentials');
  }

  await submit('/assessments', { title: 'Undated', subject_id: '1', assessment_date: '', due_date: '' });
  expect(page.url()).toMatch(/\/assessments\/\d+$/);

  for (const date of ['', '2026-02-31', '2099-01-01']) {
    await submit('/attendance/record', { batch_id: '1', date, 'status[1]': 'present' });
    expect(page.url()).toContain('/attendance/record');
  }

  const progress = { student_id: '1', subject_id: '1', progress_date: '' };
  await submit('/progress/record', { ...progress, topic_id: '5' });
  expect(page.url()).toMatch(/\/progress$/);
  // Record 1 is topic 1; topic 2 is already recorded for this student.
  await submit('/progress/1/update', { ...progress, topic_id: '2' });
  expect(page.url()).not.toMatch(/\/progress$/);
});

test('admin reaches applications from the sidebar', async ({ page }) => {
  await login(page, 'admin', 'Admin@2026');
  await page.locator('a.nav-link[href$="/admin/applications"]').click();
  await expect(page).toHaveURL(/\/admin\/applications$/);
});

test('adding an email later creates one student login', async ({ page, browser }) => {
  await login(page, 'admin', 'Admin@2026');
  const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
  const save = async (path, form) => {
    const response = await page.request.post(path, { form: { csrf_token, ...form }, maxRedirects: 0 });
    expect(response.status(), path).toBe(302);
    await page.goto(response.headers().location);
    return (await page.locator('main').innerText()) + (await page.locator('[data-flash]').evaluateAll(all => all.map(el => el.dataset.message).join('\n')));
  };
  const run = Date.now().toString(36);
  const student = { first_name: 'Later', last_name: 'Login', batch_id: '1', primary_manager_id: '1', training_status: 'active' };
  await save('/students', { ...student, email: '' });
  const path = new URL(page.url()).pathname + '/update';

  // An address used by staff must never be linked to a student.
  const staff = await save(path, { ...student, email: 'admin@siitpartners.com' });
  expect(staff).toContain('already belongs to another account');
  expect(staff).not.toContain('Login credentials');

  const added = await save(path, { ...student, email: `later.${run}@example.test` });
  const [, username, password] = added.match(/username: (\S+) \| password: (\S+)/);
  // The password is shown once, so it must stay until dismissed.
  await page.waitForTimeout(4500);
  await expect(page.locator('.swal2-popup')).toContainText(password);
  await page.locator('.swal2-confirm').click();
  await expect(page.locator('.swal2-popup')).toContainText('updated successfully');
  expect(await save(path, { ...student, email: `later.${run}@example.test` })).not.toContain('Login credentials');

  const context = await browser.newContext();
  const own = await context.newPage();
  await own.goto('/login');
  await own.fill('#login', username);
  await own.fill('#password', password);
  await own.click('button[type="submit"]');
  await expect(own).toHaveURL(/change-password/);
});

test('managers and instructors only see their own students', async ({ page, browser }) => {
  await login(page, 'admin', 'Admin@2026');
  // Seed data gives every student to instructor 1, so unassign one student.
  await page.goto('/students/2/edit');
  await page.selectOption('[name=secondary_instructor_id]', '');
  await page.locator('form:has([name=training_status]) button[type="submit"]').click();
  await page.waitForURL('**/students/2');

  const pages = ['/students', '/attendance', '/attendance/record?batch_id=1', '/attendance/record?batch_id=2',
    '/progress', '/progress/record', '/assessments/1', '/comments', '/comments/create', '/batches/1', '/batches/2', '/search?q=a'];
  const reports = ['/reports/students', '/reports/attendance', '/reports/progress', '/reports/completion'];
  // Student 1 belongs to manager 1 and instructor 1. Student 2 belongs to neither.
  const [own, other] = ['Ahmed Umar', 'Aisha Yusuf'];
  const seen = async (request, path) => {
    const response = await request.get(path, { maxRedirects: 0 });
    expect(response.status(), path).toBe(200);
    return (await response.text()).replace(/\s+/g, ' ');
  };
  for (const [user, password, paths] of [
    ['manager1', 'Manager@2026', [...pages, '/assessments/1/score', ...reports]],
    ['instructor1', 'Instructor@2026', pages.filter(path => !path.startsWith('/attendance/record'))],
  ]) {
    const context = await browser.newContext();
    const staff = await context.newPage();
    await login(staff, user, password);
    let found = 0;
    for (const path of paths) {
      const html = await seen(staff.request, path);
      expect(html.includes(other), `${user} ${path}`).toBe(false);
      if (html.includes(own)) found++;
    }
    expect(found, `${user} still sees their own student`).toBeGreaterThan(5);
    expect((await staff.request.get('/students/2')).status()).toBe(403);
  }
  // Admins are not limited.
  for (const path of ['/students', ...reports]) expect(await seen(page.request, path), path).toContain(other);
});

test('uploaded files open only for the student, their staff and admins', async ({ page, browser, playwright, baseURL }) => {
  const signIn = async (user, password) => {
    const staff = await (await browser.newContext()).newPage();
    await login(staff, user, password);
    return staff.request;
  };
  await login(page, 'admin', 'Admin@2026');
  const upload = async id => {
    await page.goto(`/students/${id}`);
    const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
    await page.request.post(`/students/${id}/documents/upload`, { multipart: {
      csrf_token, doc_name: `Private ${id}`, document: { name: 'note.txt', mimeType: 'text/plain', buffer: Buffer.from(`Private note ${id}`) },
    } });
    await page.goto(`/students/${id}`);
    return page.locator('a[href*="/uploads/"]', { hasText: `Private ${id}` }).first().getAttribute('href');
  };
  const own = await upload(1);
  const other = await upload(2);
  expect(await (await page.request.get(other)).text()).toBe('Private note 2');

  // Student 1 belongs to manager 1. Student 2 belongs to someone else.
  for (const request of [await signIn('manager1', 'Manager@2026'), await signIn('student1', 'Student@2026')]) {
    expect(await (await request.get(own)).text()).toBe('Private note 1');
    expect((await request.get(other)).status()).toBe(403);
  }
  const visitor = await playwright.request.newContext({ baseURL });
  const response = await visitor.get(own, { maxRedirects: 0 });
  expect(response.status()).toBe(302);
  expect(await response.text()).not.toContain('Private note');
});
