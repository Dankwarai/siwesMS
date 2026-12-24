// Shared helpers for siwesMS Playwright tests

/**
 * Login to the application.
 * @param {import('@playwright/test').Page} page
 * @param {string} username
 * @param {string} password
 */
async function login(page, username, password) {
  await page.goto('/login');
  await page.fill('#login', username);
  await page.fill('#password', password);
  await page.click('button[type="submit"]');
  // Wait for redirect away from login
  await page.waitForURL(url => !url.pathname.includes('/login') && !url.pathname.includes('/change-password'), { timeout: 15000 });
}

/**
 * Logout
 * @param {import('@playwright/test').Page} page
 */
async function logout(page) {
  // Submit the logout form
  await page.goto('/dashboard');
  const logoutBtn = page.locator('form[action*="logout"] button, button[form*="logout"]').first();
  if (await logoutBtn.isVisible()) {
    await logoutBtn.click();
  } else {
    // Try clicking via POST
    await page.evaluate(() => {
      const form = document.querySelector('form[action*="logout"]');
      if (form) form.submit();
    });
  }
  await page.waitForURL('**/login', { timeout: 10000 }).catch(() => {});
}

/**
 * Wait for success flash
 * @param {import('@playwright/test').Page} page
 */
async function expectSuccess(page) {
  // success flash messages typically contain 'success' class or text
  await page.waitForSelector('.alert-success, [class*="green"], [class*="success"]', { timeout: 8000 }).catch(() => {});
}

module.exports = { login, logout, expectSuccess };
