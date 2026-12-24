// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * User stories: learners and teachers meet the Learn Tip block (P0, issue #6).
 *
 * @module     block_coursectrllearntip/learntip.spec
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const { test, expect } = require('@playwright/test');
const { loginAs, open, env, fitsViewport, expectAccessible, setDark, shot } = require('./helpers');

const BLOCK = '[data-region="block_coursectrllearntip-content"]';
const courseurl = () => `/course/view.php?id=${env('LEARNTIP_COURSEID')}`;

test('a learner opens the recommended activity with the keyboard', async ({ page }) => {
  await loginAs(page, env('COURSECTRL_STUDENT'), env('COURSECTRL_PASSWORD'));
  await open(page, courseurl());
  const link = page.locator(BLOCK).locator('[data-region="block_coursectrllearntip-tiplink"]');
  await link.focus();
  await page.keyboard.press('Enter');
  await expect(page).toHaveURL(/\/mod\/page\/view\.php\?id=/);
});

test('a teacher reaches Course Control Hub from the block with the keyboard', async ({ page }) => {
  await loginAs(page, env('COURSECTRL_TEACHER'), env('COURSECTRL_PASSWORD'));
  await open(page, courseurl());
  const link = page.locator(BLOCK).getByRole('link', { name: 'Open Course Control Hub' });
  await link.focus();
  await page.keyboard.press('Enter');
  await expect(page).toHaveURL(/\/local\/coursectrl\/index\.php\?courseid=/);
});

test('the block fits a 360 px wide screen and has no serious accessibility violations', async ({ page }) => {
  await loginAs(page, env('COURSECTRL_STUDENT'), env('COURSECTRL_PASSWORD'));
  await page.setViewportSize({ width: 360, height: 800 });
  await open(page, courseurl());
  const block = page.locator(BLOCK);
  if (!(await block.isVisible())) {
    await page.getByRole('button', { name: 'Open block drawer' }).click();
  }
  await expect(block).toBeVisible();
  await expect(page.locator('.drawer.drawer-right.show')).toHaveCount(1);
  await page.waitForTimeout(600);
  await fitsViewport(page, BLOCK);
  await expectAccessible(page, BLOCK);
});

const matrixurl = () => `/course/view.php?id=${env('LEARNTIP_MATRIXID')}`;

test('a teacher sees the block as a learner would and returns', async ({ page }) => {
  await loginAs(page, env('COURSECTRL_TEACHER'), env('COURSECTRL_PASSWORD'));
  await open(page, matrixurl());
  const block = page.locator(BLOCK);
  const tiles = block.locator('[data-region="block_coursectrllearntip-tile"]');
  await expect(block).toContainText('Teacher view');
  await expect(block.locator('a[aria-label^="Secret group task"]')).toHaveCount(1);
  const all = await tiles.count();
  await block.getByRole('link', { name: 'View as a learner' }).click();
  await page.getByRole('button', { name: 'Student', exact: true }).click();
  await expect(block).toContainText('Preview as a learner');
  await expect(tiles).toHaveCount(all - 1);
  // Not in tiles, labels, details or counts either.
  expect(await block.evaluate((el) => el.outerHTML)).not.toContain('Secret');
  await expect(block.getByRole('link', { name: 'Open Course Control Hub' })).toHaveCount(0);
  await expectAccessible(page, BLOCK);
  await shot(block, 'learner-preview');
  await open(page, `/course/switchrole.php?id=${env('LEARNTIP_MATRIXID')}&switchrole=-1`);
  await page.getByRole('button', { name: 'Return to my normal role' }).click();
  await open(page, matrixurl());
  await expect(tiles).toHaveCount(all);
});

/**
 * Open the course with all kinds of tiles as the learner.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {number} width Width of the window.
 * @returns {Promise<import('@playwright/test').Locator>} The block.
 */
async function openMatrix(page, width = 1280) {
  await loginAs(page, env('COURSECTRL_STUDENT'), env('COURSECTRL_PASSWORD'));
  await page.setViewportSize({ width, height: 800 });
  await open(page, matrixurl());
  const block = page.locator(BLOCK);
  if (!(await block.isVisible())) {
    await page.getByRole('button', { name: 'Open block drawer' }).click();
  }
  await expect(block.locator('[data-region="block_coursectrllearntip-filters"]')).toBeVisible();
  return block;
}

const tile = (block, name) => block.locator(`a.block_coursectrllearntip-tile[aria-label^="${name}:"]`);

test('outline, fill, access colour and mark of every kind of tile', async ({ page }) => {
  const block = await openMatrix(page);
  const look = (name) => tile(block, name).evaluate((el) => {
    const style = getComputedStyle(el);
    return { border: style.borderTopWidth, fill: style.backgroundColor, stripe: getComputedStyle(el, '::after').content,
      symbol: el.textContent.trim() };
  });
  const white = 'rgb(255, 255, 255)';
  const open = 'rgb(185, 232, 196)';
  // Structure: completion gives the outline, a grade the fill, whatever the result is.
  expect(await look('Neither')).toMatchObject({ border: '1px', fill: white, symbol: '' });
  expect(await look('Only completion')).toMatchObject({ border: '3px', fill: white, symbol: '' });
  expect(await look('Only grade')).toMatchObject({ border: '1px', fill: open, stripe: 'none', symbol: '' });
  expect(await look('Passed')).toMatchObject({ border: '3px', fill: open, symbol: '✓' });
  // Results.
  expect(await look('Try again')).toMatchObject({ border: '3px', fill: 'rgb(202, 49, 32)', symbol: '!' });
  expect(await look('Used up')).toMatchObject({ fill: 'rgb(122, 20, 16)', symbol: '×' });
  expect(await look('Hidden result')).toMatchObject({ fill: open, symbol: '?' });
  // Access of unfilled tiles: a stripe.
  const stripe = (name) => tile(block, name).evaluate((el) => getComputedStyle(el, '::after').backgroundColor);
  expect(await stripe('Only completion')).toBe(open);
  expect(await stripe('Conditional')).toBe('rgb(55, 142, 48)');
  expect(await stripe('Locked')).toBe('rgb(224, 227, 228)');
  expect(await stripe('Expired')).toBe('rgb(98, 105, 113)');
  // Hidden activities and hidden grades leave no trace.
  expect(await block.innerHTML()).not.toContain('Secret page');
  await expect(tile(block, 'Hidden result')).toHaveAttribute('aria-label', /result not published yet/);
  await block.locator('[data-region="block_coursectrllearntip-matrix"]').screenshot({ path: 'test-results/matrix.png' });
});

test('the three filters show what they say, also with the keyboard', async ({ page }) => {
  const block = await openMatrix(page);
  const shown = () => block.locator('[data-region="block_coursectrllearntip-tile"]:visible a')
    .evaluateAll((els) => els.map((el) => el.getAttribute('aria-label').split(':')[0]));
  expect(await shown()).toHaveLength(11);
  await block.getByRole('button', { name: /^Open now/ }).focus();
  await page.keyboard.press('Enter');
  expect(await shown()).toEqual(['Only completion', 'Only grade', 'Try again', 'Hidden result', 'Conditional', 'Essay']);
  await expect(block.getByRole('button', { name: /^Open now \(6\)/ })).toHaveAttribute('aria-pressed', 'true');
  await block.getByRole('button', { name: /^Still reachable/ }).click();
  const reachable = await shown();
  expect(reachable).toContain('Locked');
  expect(reachable).not.toContain('Expired');
});

test('one tab stop, arrow keys, details with position and entry, Escape', async ({ page }) => {
  const block = await openMatrix(page);
  await expect(block.locator('a.block_coursectrllearntip-tile[tabindex="0"]')).toHaveCount(1);
  await tile(block, 'Neither').focus();
  await page.keyboard.press('ArrowRight');
  await expect(tile(block, 'Only completion')).toBeFocused();
  await page.keyboard.press('Enter');
  const details = block.locator('[data-region="block_coursectrllearntip-details"]');
  await expect(details).toBeVisible();
  await expect(details.getByRole('link', { name: 'Only completion', exact: true })).toHaveAttribute('href', /course\/.*#module-\d+$/);
  await expect(details.getByRole('link', { name: 'Open "Only completion"' })).toHaveAttribute('href', /mod\/page\/view\.php/);
  await expect(details).toContainText('needed for 1 further activity');
  await expectAccessible(page, BLOCK);
  await page.keyboard.press('Escape');
  await expect(details).toBeHidden();
  await page.keyboard.press('End');
  await page.keyboard.press('Home');
  await expect(tile(block, 'Neither')).toBeFocused();
  // A locked activity: where it is, but no way in.
  await tile(block, 'Locked').click();
  await expect(details.getByRole('link')).toHaveCount(1);
  await expect(details).toContainText('waits for "Only completion"');
  await expect(details).not.toContainText('modedit');
  await details.getByRole('link').click();
  await expect(page).toHaveURL(/#module-\d+$/);
});

test('ticking an activity refreshes the block; a failure keeps it and offers another try', async ({ page }) => {
  const block = await openMatrix(page);
  await block.getByRole('button', { name: /^Still reachable/ }).click();
  let fail = true;
  await page.route(/lib\/ajax\/service\.php.*core_get_fragment/, (route) => (fail ? route.abort() : route.continue()));
  // Nothing depends on this activity, so core changes the page without loading it again.
  const item = page.locator('li.activity').filter({ hasText: 'Conditional' });
  await item.getByRole('button', { name: /done/i }).click();
  const error = block.locator('[data-region="block_coursectrllearntip-refresherror"]');
  await expect(error).toBeVisible();
  await expect(tile(block, 'Conditional')).toBeVisible();
  fail = false;
  await error.getByRole('button', { name: 'Try again' }).click();
  await expect(tile(block, 'Conditional')).toHaveText('✓');
  await expect(block.locator('[data-region="block_coursectrllearntip-recent"]')).toContainText('Done: Conditional');
  await expect(block.getByRole('button', { name: /^Still reachable/ })).toHaveAttribute('aria-pressed', 'true');
});

test('study times, reminder and calendar: set, download, subscribe, revoke', async ({ page, request }) => {
  await loginAs(page, env('COURSECTRL_STUDENT'), env('COURSECTRL_PASSWORD'));
  await open(page, `/local/coursectrl/mylearning.php?courseid=${env('LEARNTIP_MATRIXID')}`);
  await page.getByLabel('Weekend', { exact: true }).selectOption({ label: 'I keep it free if possible' });
  await page.getByRole('button', { name: 'Save study times' }).click();
  await expect(page.getByText('Your study times have been saved.')).toBeVisible();
  await expect(page.getByLabel('Weekend', { exact: true })).toHaveValue('avoid');

  await page.getByLabel('Activity', { exact: true }).selectOption({ index: 0 });
  await page.getByLabel('1 day before').check();
  await page.getByRole('button', { name: 'Set reminder' }).click();
  await expect(page.locator('[data-region="local_coursectrl-reminderstate"]')).toContainText('planned for');
  await expectAccessible(page, '[data-region="local_coursectrl-learner"]');

  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.locator('[data-region="local_coursectrl-icsreminders"]').click(),
  ]);
  expect(download.suggestedFilename()).toBe('coursectrl.ics');

  await page.getByRole('button', { name: 'Create subscription' }).click();
  const address = await page.locator('[data-region="local_coursectrl-newfeed"] input').inputValue();
  expect(page.url()).not.toContain('token');
  const answer = await request.get(address);
  expect(answer.status()).toBe(200);
  expect(answer.headers()['content-type']).toContain('text/calendar');
  expect(answer.headers()['referrer-policy']).toBe('no-referrer');
  expect(answer.headers()['set-cookie']).toBeUndefined();
  const file = await answer.text();
  expect(file).toContain('Deadline: Essay');
  expect(file).toContain('BEGIN:VALARM');
  // The address is shown once.
  await page.reload();
  await expect(page.locator('[data-region="local_coursectrl-newfeed"]')).toHaveCount(0);
  await page.locator('[data-region="local_coursectrl-feeds"]').getByRole('button').click();
  expect((await request.get(address)).status()).toBe(404);
  await page.setViewportSize({ width: 320, height: 800 });
  await fitsViewport(page, '[data-region="local_coursectrl-learner"]');
});

for (const [name, setup] of [
  ['320 px', async () => {}],
  ['dark mode', async (page) => test.skip(!await setDark(page), 'Moodle itself is not readable with dark colours in this release')],
  ['forced colours', async (page) => page.emulateMedia({ forcedColors: 'active' })],
  ['200 % text', async (page) => page.evaluate(() => { document.documentElement.style.fontSize = '200%'; })],
]) {
  test(`the matrix stays complete and readable: ${name}`, async ({ page }) => {
    const block = await openMatrix(page, name === '320 px' ? 320 : 1280);
    await setup(page);
    await expect(tile(block, 'Try again')).toBeVisible();
    await page.waitForTimeout(600);
    await fitsViewport(page, '[data-region="block_coursectrllearntip-matrix"]');
    // Fill and mark survive.
    expect(await tile(block, 'Try again').evaluate((el) => getComputedStyle(el).backgroundColor)).toBe('rgb(202, 49, 32)');
    await expect(tile(block, 'Used up')).toHaveText('×');
    if (name !== 'forced colours') {
      await expectAccessible(page, '[data-region="block_coursectrllearntip-matrix"]');
    }
  });
}

test('without JavaScript the tip, the choices and the tiles work', async ({ browser }) => {
  const context = await browser.newContext({ javaScriptEnabled: false, baseURL: env('COURSECTRL_BASE_URL') });
  const page = await context.newPage();
  await page.goto('/login/index.php');
  await page.locator('#username').fill(env('COURSECTRL_STUDENT'));
  await page.locator('#password').fill(env('COURSECTRL_PASSWORD'));
  await page.locator('#loginbtn').click();
  await page.goto(matrixurl());
  const block = page.locator(BLOCK);
  await expect(block.locator('[data-region="block_coursectrllearntip-filters"]')).toBeHidden();
  await expect(tile(block, 'Locked')).toHaveAttribute('href', /#module-\d+$/);
  await block.getByRole('button', { name: 'Not today' }).click();
  await expect(block).toContainText('Put aside today: 1');
  await context.close();
});
