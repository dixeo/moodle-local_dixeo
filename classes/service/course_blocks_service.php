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

namespace local_dixeo\service;

/**
 * Adds the Dixeo blocks a course needs when one of its features is turned on.
 *
 * Blocks are only ever added: turning a feature off leaves them where they are.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_blocks_service {
    /** @var string[] Blocks added when Dixeo is turned on in a course, top first. */
    public const DIXEO_BLOCKS = ['dixeo_modulegen', 'dixeo_tutor'];

    /** @var string[] Blocks added when the tutor is turned on in a course. */
    public const TUTOR_BLOCKS = ['dixeo_tutor'];

    /**
     * Add each block the course does not have yet, in the course page's default region.
     *
     * Blocks whose plugin is missing or disabled on the site are left out.
     *
     * @param int $courseid Course id.
     * @param string[] $blocknames Block names without the block_ prefix.
     * @return string[] The blocks added.
     */
    public function ensure_blocks(int $courseid, array $blocknames): array {
        global $CFG, $DB;

        if ($courseid <= SITEID) {
            return [];
        }
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$context) {
            return [];
        }

        $missing = [];
        foreach ($blocknames as $blockname) {
            if (!$DB->record_exists('block', ['name' => $blockname, 'visible' => 1])) {
                continue;
            }
            if ($DB->record_exists('block_instances', ['blockname' => $blockname, 'parentcontextid' => $context->id])) {
                continue;
            }
            $missing[] = $blockname;
        }
        if ($missing === []) {
            return [];
        }

        require_once($CFG->libdir . '/blocklib.php');
        $course = get_course($courseid);
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_pagelayout('course');
        $page->set_pagetype('course-view-' . $course->format);
        $page->blocks->add_blocks([$page->blocks->get_default_region() => $missing], 'course-view-*');

        return $missing;
    }
}
