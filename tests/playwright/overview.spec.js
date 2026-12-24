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
 * @module     block_coursectrllearntip/overview.spec
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const { test, expect } = require('@playwright/test');
const { loginAs, open, env, expectAccessible, shot } = require('./helpers');

// This file always records a trace, so that the CI artifact holds one also for a green run.
test.use({ trace: 'on' });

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
  await expect(tip).toContainText('Needed for "Next chapter".');
  const tiles = block.locator('[data-region="block_coursectrllearntip-tile"]');
  await expect(tiles).toHaveCount(2);
  await expect(tiles.nth(1).locator('a')).toHaveAttribute('aria-label', /Next chapter: not open yet; waits for "First steps"/);
  await expect(block.getByRole('link', { name: 'Open Course Control Hub' })).toHaveCount(0);
  await shot(block, 'block');
  await expectAccessible(page, BLOCK);
});
