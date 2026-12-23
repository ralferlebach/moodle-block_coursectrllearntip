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
 * Learn Tip block: one explainable next learning step for the learner (P0 scaffold).
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_coursectrllearntip\local\recommendation_backend;
use block_coursectrllearntip\output\block_content;

/**
 * Learn Tip block.
 *
 * Shows the learner's next step (with reason and alternative) and a status matrix of their own
 * activities. All data comes from the read-only learner service of local_coursectrl; the block
 * never evaluates availability itself and says honestly when the service cannot answer.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_coursectrllearntip extends block_base {
    /**
     * Initialise the block title.
     */
    public function init(): void {
        $this->title = get_string('pluginname', 'block_coursectrllearntip');
    }

    /**
     * Learn Tip belongs to a course page only.
     *
     * @return array
     */
    public function applicable_formats(): array {
        return ['course-view' => true, 'site' => false, 'my' => false, 'mod' => false];
    }

    /**
     * One instance per course is enough.
     *
     * @return bool
     */
    public function instance_allow_multiple(): bool {
        return false;
    }

    /**
     * No global settings in P0.
     *
     * @return bool
     */
    public function has_config(): bool {
        return false;
    }

    /**
     * Block content.
     *
     * @return stdClass|null
     */
    public function get_content(): ?stdClass {
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $context = $this->context ?? context_block::instance($this->instance->id);
        if (!has_capability('block/coursectrllearntip:view', $context)) {
            return $this->content;
        }
        $courseid = (int) $this->page->course->id;
        $coursecontext = context_course::instance($courseid);
        $renderable = new block_content(
            new recommendation_backend(),
            $courseid,
            has_capability('local/coursectrl:view', $coursecontext),
            0,
            (int) $context->id
        );
        $this->page->requires->js_call_amd('block_coursectrllearntip/block', 'init', [(int) $context->id]);
        // The page renderer, not the global $OUTPUT: blocks can render during page setup.
        $this->content->text = $this->page->get_renderer('core')->render_from_template(
            'block_coursectrllearntip/content',
            $renderable->export_for_template($this->page->get_renderer('core'))
        );
        return $this->content;
    }
}
