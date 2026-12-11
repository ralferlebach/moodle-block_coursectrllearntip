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
const { loginAs, open, env, fitsViewport, expectAccessible } = require('./helpers');

const BLOCK = '[data-region="block_coursectrllearntip-content"]';
const courseurl = () => `/course/view.php?id=${env('LEARNTIP_COURSEID')}`;

test('a learner sees the next step, why, and the activity matrix', async ({ page }) => {
  await loginAs(page, env('COURSECTRL_STUDENT'), env('COURSECTRL_PASSWORD'));
  await open(page, courseurl());
  const block = page.locator(BLOCK);
  await expect(block).toHaveAttribute('data-status', 'available');
  const tip = block.locator('[data-region="block_coursectrllearntip-tip"]');
  await expect(tip).toContainText('Your next step');
  await expect(tip.getByRole('link', { name: 'First steps' })).toBeVisible();
  await expect(tip).toContainText('opens up 1 further activities');
  const tiles = block.locator('[data-region="block_coursectrllearntip-tile"]');
  await expect(tiles).toHaveCount(2);
  // The locked activity is described, not linked.
  await expect(tiles.nth(1).getByRole('img')).toHaveAttribute('aria-label', /Next chapter: .*opens later/);
  await expect(block.getByRole('link', { name: 'Open Course Control Hub' })).toHaveCount(0);
});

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
