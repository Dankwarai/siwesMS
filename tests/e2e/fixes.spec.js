const { test, expect } = require('@playwright/test');
const { login } = require('./helpers');

// Writes to the disposable demo database prepared by tests/fixtures.
test.skip(!process.env.E2E_BASE_URL, 'Requires a disposable server');

const run = Date.now().toString(36);
const today = new Date().toISOString().slice(0, 10);
const passwords = { admin: 'Admin@2026', manager1: 'Manager@2026', student1: 'Student@2026' };

async function as(browser, user, password = passwords[user]) {
  const page = await (await browser.newContext()).newPage();
  await login(page, user, password);
  return page;
}
const messages = page => page.locator('[data-flash]').evaluateAll(all => all.map(el => el.dataset.message).join('\n'));
async function post(page, path, form, options = {}) {
  await page.goto('/dashboard');
  const csrf_token = await page.locator('meta[name=csrf-token]').getAttribute('content');
  return page.request.post(path, { form: { csrf_token, ...form }, maxRedirects: 0, ...options });
}
const code = async (page, path) => (await page.request.get(path, { maxRedirects: 0 })).status();

test('attendance keeps earlier entries and saves changed times', async ({ browser }) => {
  const manager = await as(browser, 'manager1');
  const sheet = `/attendance/record?batch_id=1&date=${today}`;
  const save = async () => {
    await manager.getByRole('button', { name: 'Save Attendance' }).click();
    await manager.waitForURL('**/attendance?**');
  };
  await manager.goto(sheet);
  await manager.locator('[name="status[1]"][value=late]').check({ force: true });
  await manager.fill('[name="time_in[1]"]', '10:15');
  await manager.fill('[name="comment[1]"]', 'Bus was late');
  await save();
  await manager.goto(sheet);
  await expect(manager.locator('[name="status[1]"][value=late]')).toBeChecked();
  await expect(manager.locator('[name="time_in[1]"]')).toHaveValue('10:15');
  await expect(manager.locator('[name="comment[1]"]')).toHaveValue('Bus was late');
  await manager.fill('[name="time_in[1]"]', '10:45');
  await save();
  await manager.goto(sheet);
  await expect(manager.locator('[name="status[1]"][value=late]')).toBeChecked();
  await expect(manager.locator('[name="time_in[1]"]')).toHaveValue('10:45');
});

test('extra permissions never reach another manager\'s students', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  await admin.goto('/roles');
  const role = await admin.locator('a[href*="/roles/3"]').first().getAttribute('href');
  await admin.goto(role);
  const boxes = admin.locator('input[name="permissions[]"]');
  const before = await boxes.evaluateAll(all => all.filter(b => b.checked).map(b => b.value));
  const all = await boxes.evaluateAll(list => list.map(b => b.value));
  const grant = async list => {
    await admin.goto('/dashboard');
    await admin.evaluate(async ids => {
      const body = new URLSearchParams({ csrf_token: document.querySelector('meta[name=csrf-token]').content });
      ids.forEach(id => body.append('permissions[]', id));
      await fetch('/roles/3/permissions', { method: 'POST', body });
    }, list);
  };
  await grant(all);
  try {
    const manager = await as(browser, 'manager1');
    expect(await code(manager, '/students/1/edit')).toBe(200);
    expect(await code(manager, '/students/2/edit')).toBe(403);
    expect((await post(manager, '/students/2/update', { first_name: 'Hacked' })).status()).toBe(403);
    expect((await post(manager, '/students/2/delete', {})).status()).toBe(403);

    // Find one attendance and one progress record for each student
    const ids = async (path, name, kind) => {
      await admin.goto(`${path}?search=${name}`);
      const link = await admin.locator(`a[href*="/${kind}/"][href$="/edit"]`).first().getAttribute('href');
      return Number(link.match(/(\d+)\/edit$/)[1]);
    };
    const [ownAtt, otherAtt] = [await ids('/attendance', 'Ahmed', 'attendance'), await ids('/attendance', 'Aisha', 'attendance')];
    const [ownPro, otherPro] = [await ids('/progress', 'Ahmed', 'progress'), await ids('/progress', 'Aisha', 'progress')];
    expect(await code(manager, `/attendance/${ownAtt}/edit`)).toBe(200);
    expect(await code(manager, `/attendance/${otherAtt}/edit`)).toBe(403);
    expect(await code(manager, `/progress/${ownPro}/edit`)).toBe(200);
    expect(await code(manager, `/progress/${otherPro}/edit`)).toBe(403);
    expect((await post(manager, `/progress/${otherPro}/delete`, {})).status()).toBe(403);
    expect((await admin.request.get(`/progress/${otherPro}/edit`)).status()).toBe(200);

    expect(await code(manager, '/reports/student/1/print')).toBe(200);
    expect(await code(manager, '/reports/student/2/print')).toBe(403);
    const csv = await (await manager.request.get('/reports/students/export?format=csv')).text();
    expect(csv).toContain('Ahmed Umar');
    expect(csv).not.toContain('Aisha Yusuf');
  } finally {
    await grant(before);
  }
});

test('student profile shows one tab at a time without script errors', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  const errors = [];
  admin.on('pageerror', e => errors.push(e.message));
  await admin.goto('/students/1');
  await expect(admin.locator('[role=tabpanel]:visible')).toHaveCount(1);
  await admin.getByRole('tab', { name: 'Comments' }).click();
  await expect(admin.locator('[role=tabpanel]:visible')).toHaveCount(1);
  await expect(admin.locator('#tab-comments')).toBeVisible();
  expect(errors).toEqual([]);
});

test('student saves their profile and sees only public comments', async ({ browser }) => {
  const manager = await as(browser, 'manager1');
  for (const visibility of ['public', 'manager']) {
    await post(manager, '/comments', { student_id: 1, comment: `${visibility} note ${run}`, visibility });
  }
  const student = await as(browser, 'student1');
  await student.goto('/dashboard');
  await expect(student.locator('main')).toContainText(`public note ${run}`);
  await expect(student.locator('main')).not.toContainText(`manager note ${run}`);
  await student.goto('/profile');
  await student.getByRole('button', { name: 'Save Profile' }).click();
  await student.waitForURL('**/profile');
  expect(await messages(student)).toContain('Profile updated');
});

test('SMTP password is never shown again', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  const secret = `Secret-${run}`;
  const field = admin.locator('[name="setting[email.password]"]');
  const save = () => admin.locator('form:has([name="setting[email.password]"]) button[type=submit]').first().click();
  await admin.goto('/settings?group=email');
  await field.fill(secret);
  await save();
  await admin.waitForLoadState();
  expect(await admin.content()).not.toContain(secret);
  await expect(field).toHaveAttribute('placeholder', /Saved/);
  await save(); // blank keeps it
  await admin.waitForLoadState();
  await expect(field).toHaveAttribute('placeholder', /Saved/);
  expect(await (await admin.request.get('/audit')).text()).not.toContain(secret);
});

test('bad input gets a message instead of an error page', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  const flashAfter = async (from, path, form) => {
    await admin.goto(from);
    const reply = await post(admin, path, form, { headers: { referer: new URL(from, admin.url()).href } });
    expect(reply.status(), path).toBe(302);
    await admin.goto(from);
    return messages(admin);
  };
  const user = { name: 'Edited', status: 'active', role: 5 };
  expect(await flashAfter('/users/9/edit', '/users/9/update', { ...user, email: 'admin@siitpartners.com' })).toContain('already in use');
  expect(await flashAfter('/users/9/edit', '/users/9/update', { ...user, email: 'x@example.test', password: 'a' })).toContain('at least 8');
  expect(await flashAfter('/batches/create', '/batches', { name: `B${run}`, start_date: '2026-05-01', end_date: '2026-04-01' })).toContain('End date');

  const visitor = await (await browser.newContext()).newPage();
  const apply = async fields => {
    await visitor.goto('/register');
    const values = {
      first_name: 'Test', last_name: 'Person', email: `t${run}@example.test`, phone: '08012345678', institution: 'Poly',
      course: 'CS', matric_no: `T/${run}`, siwes_start_date: '2026-01-01', siwes_end_date: '2026-03-01', ...fields,
    };
    for (const [name, value] of Object.entries(values)) await visitor.fill(`#${name}`, value);
    await visitor.locator('form[action$="/register"] button[type=submit]').click();
    await visitor.waitForLoadState();
    return visitor.locator('body').innerText();
  };
  expect(await apply({ first_name: 'x'.repeat(80) })).toContain('must not exceed 60');
  expect(await apply({ email: 'admin@siitpartners.com' })).toContain('An account with this email already exists');
});

test('registration form is empty again after a successful application', async ({ browser }) => {
  const page = await (await browser.newContext()).newPage();
  const values = {
    first_name: 'Hadiza', last_name: 'Sule', email: `clear${run}@example.test`, phone: '08012345678', institution: 'Poly',
    course: 'CS', matric_no: `CL/${run}`, siwes_start_date: '2026-01-01', siwes_end_date: '2026-03-01',
  };
  const submit = () => page.locator('form[action$="/register"] button[type=submit]').click();
  await page.goto('/register');
  for (const [name, value] of Object.entries(values)) await page.fill(`#${name}`, value);
  await page.fill('#phone', '');
  await submit();
  await expect(page.locator('#first_name')).toHaveValue('Hadiza'); // kept so it can be corrected
  await page.fill('#phone', values.phone);
  await submit();
  await expect(page).toHaveURL(/register\/thanks/);
  await page.goBack(); // the browser must not put them back either
  for (const name of Object.keys(values)) await expect(page.locator(`#${name}`)).toHaveValue('');
  await page.goto('/register');
  for (const name of Object.keys(values)) await expect(page.locator(`#${name}`)).toHaveValue('');
});

test('students can be registered and approved when email does not work', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  const mail = fields => post(admin, '/settings?group=email', Object.fromEntries(Object.entries(fields).map(([k, v]) => [`setting[email.${k}]`, v])));
  await mail({ driver: 'smtp', host: '127.0.0.1', port: '9' }); // nothing listens here
  try {
    const page = await (await browser.newContext()).newPage();
    await page.goto('/register');
    for (const [name, value] of Object.entries({
      first_name: 'Musa', last_name: 'Bala', email: `nomail${run}@example.test`, phone: '08012345678', institution: 'Poly',
      course: 'CS', matric_no: `NM/${run}`, siwes_start_date: '2026-01-01', siwes_end_date: '2026-03-01',
    })) await page.fill(`#${name}`, value);
    await page.locator('form[action$="/register"] button[type=submit]').click();
    await expect(page).toHaveURL(/register\/thanks/);
    await admin.goto(`/admin/applications?search=nomail${run}`);
    const id = await admin.locator('tr[data-app-id]').first().getAttribute('data-app-id');
    const reply = await (await post(admin, `/admin/applications/${id}/approve`, { batch_id: 1, manager_id: 1 })).json();
    expect(reply).toMatchObject({ success: true });
    expect(reply).not.toHaveProperty('password');
    await admin.goto('/dashboard');
    const [, username, password] = (await messages(admin)).match(/username: (\S+) \| password: (\S+)/);
    await page.goto('/login');
    await page.fill('#login', username);
    await page.fill('#password', password);
    await page.click('button[type=submit]');
    await page.waitForURL(/change-password/);
  } finally {
    await mail({ driver: 'log', host: 'smtp.gmail.com', port: '587' });
  }
});

test('Excel files with a marker import, and names are never formulas', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  await admin.goto('/students/import');
  const csv = '\uFEFFfirst_name,middle_name,last_name,siwes_start_date,siwes_end_date,training_status\r\n'
    + `=SUM(,Mid,Import${run},2026-01-01,2026-03-01,completed\r\nBad,,Status${run},,,unknown\r\n`;
  await admin.setInputFiles('#file', { name: 'students.csv', mimeType: 'text/csv', buffer: Buffer.from(csv) });
  await admin.locator('form:has(#file) button[type=submit]').click();
  await admin.waitForURL('**/students');
  expect(await messages(admin)).toContain('1 imported, 1 skipped');
  const text = await (await admin.request.get('/reports/students/export?format=csv')).text();
  expect(text).toContain(`'=SUM( Import${run}`);
  expect(text).toMatch(new RegExp(`Import${run}.*completed`));
  expect((await admin.request.get('/reports/students/export?format=xlsx')).status()).toBe(200);
});

test('new password must differ and deactivated accounts are signed out', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  const email = `gone${run}@example.test`;
  const password = 'Temporary@1';
  await post(admin, '/users', { name: 'Leaving Soon', username: `gone${run}`, email, password, status: 'active', role: 4, 'roles[]': 4 });
  const user = await as(browser, `gone${run}`, password);
  await user.goto('/change-password');
  for (const id of ['current_password', 'password', 'password_confirmation']) await user.fill(`#${id}`, password);
  await user.locator('form[action$="/change-password"] button[type=submit]').click();
  await user.waitForLoadState();
  expect(await messages(user)).toContain('different from your current');
  expect(await code(user, '/profile')).toBe(200);

  await admin.goto(`/users?search=gone${run}`);
  const edit = await admin.locator('a[href*="/users/"][href$="/edit"]').first().getAttribute('href');
  await post(admin, new URL(edit, admin.url()).pathname.replace('/edit', '/update'), { name: 'Leaving Soon', email, status: 'inactive', role: 4, 'roles[]': 4 });
  const reply = await user.request.get('/profile', { maxRedirects: 0 });
  expect(reply.headers().location).toMatch(/\/login$/);
});

test('maintenance mode leaves a way back in', async ({ browser }) => {
  const admin = await as(browser, 'admin');
  const student = await as(browser, 'student1');
  const set = value => post(admin, '/settings?group=system', { 'setting[system.maintenance_mode]': value });
  await set('1');
  try {
    expect(await code(student, '/dashboard')).toBe(503);
    const again = await as(browser, 'admin');
    expect(await code(again, '/settings')).toBe(200);
  } finally {
    await set('0');
  }
  expect(await code(student, '/dashboard')).toBe(200);
});

test('server source and private folders are not downloadable', async ({ request }) => {
  const reply = await request.get('/index.php', { maxRedirects: 0 });
  expect(await reply.text()).not.toContain('Front controller');
});
