<?php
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
 * Upgrade steps for block_coursectrllearntip.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the block_coursectrllearntip plugin.
 *
 * The function name follows the core convention xmldb_<type>_<name>_upgrade; the template's
 * xmldb_<name>_upgrade would never be called for a block.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool
 */
function xmldb_block_coursectrllearntip_upgrade($oldversion) {
    // Add steps as "if ($oldversion < <version>) { ... upgrade_block_savepoint(...); }".
    return true;
}
