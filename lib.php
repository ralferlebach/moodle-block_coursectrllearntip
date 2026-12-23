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
 * Callbacks of the Learn Tip block.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_coursectrllearntip\local\recommendation_backend;
use block_coursectrllearntip\output\block_content;

/**
 * Fresh content of the block after the learner completed something on the course page.
 *
 * @param array $args context: the block context.
 * @return string HTML
 */
function block_coursectrllearntip_output_fragment_content(array $args): string {
    global $PAGE;
    $context = $args['context'];
    $coursecontext = $context->get_course_context();
    // The fragment service checks the login for the context; the capability is checked here.
    require_capability('block/coursectrllearntip:view', $context);
    $renderable = new block_content(
        new recommendation_backend(),
        (int) $coursecontext->instanceid,
        has_capability('local/coursectrl:view', $coursecontext),
        0,
        (int) $context->id
    );
    $renderer = $PAGE->get_renderer('core');
    return $renderer->render_from_template('block_coursectrllearntip/content', $renderable->export_for_template($renderer));
}
