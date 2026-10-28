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
 * Plugin version and metadata.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'block_coursectrllearntip';
$plugin->version   = 2026102100;
$plugin->requires  = 2024100700; // Moodle 4.5.
$plugin->supported = [405, 503]; // Tested on Moodle 4.5 and 5.3.
$plugin->maturity  = MATURITY_ALPHA;
$plugin->release   = '0.2.0';

// Minimum version of local_coursectrl: 1.3.0 provides the shared evidence graph
// (local_coursectrl\local\evidence) that Learn Tip consumes through the learner API.
$plugin->dependencies = [
    'local_coursectrl' => 2026102100,
];
