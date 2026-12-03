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

namespace local_dixeo\service\image\content;

/**
 * Course-context capability checks for embedded content image jobs.
 *
 * Gate stack (do not duplicate checks elsewhere without reason):
 * - {@see \local_dixeo\service\image\policy} — site admin mode settings
 * - this class — Moodle capabilities local/dixeo:contentimagegenerate|contentimageedit
 * - {@see \filter_dixeo_imageeditor\adapter\feature_gate} — filter enabled, filter/dixeo_imageeditor:edit
 *   and UI flags; paid generate and edit actions need that capability and the one from this class
 *
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class capability {
    /**
     * Require local/dixeo:contentimagegenerate in the course.
     *
     * @param int $courseid
     * @return void
     */
    public static function require_generate(int $courseid): void {
        require_capability('local/dixeo:contentimagegenerate', \context_course::instance($courseid));
    }

    /**
     * Whether a user may generate embedded content images in a course. Never uses $USER.
     *
     * @param int $courseid Course id; ids below 1 never allow generation.
     * @param int $userid Acting user id; ids below 1 never allow generation.
     * @return bool
     */
    public static function can_generate(int $courseid, int $userid): bool {
        if ($courseid < 1 || $userid < 1) {
            return false;
        }
        return has_capability('local/dixeo:contentimagegenerate', \context_course::instance($courseid), $userid);
    }

    /**
     * Require local/dixeo:contentimageedit in the course.
     *
     * @param int $courseid
     * @return void
     */
    public static function require_edit(int $courseid): void {
        require_capability('local/dixeo:contentimageedit', \context_course::instance($courseid));
    }

    /**
     * Whether a user may edit embedded content images with AI in a course. Never uses $USER.
     *
     * @param int $courseid Course id; ids below 1 never allow editing.
     * @param int $userid Acting user id; ids below 1 never allow editing.
     * @return bool
     */
    public static function can_edit(int $courseid, int $userid): bool {
        if ($courseid < 1 || $userid < 1) {
            return false;
        }
        return has_capability('local/dixeo:contentimageedit', \context_course::instance($courseid), $userid);
    }
}
