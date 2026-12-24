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
    return page.locator('body').innerText();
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
