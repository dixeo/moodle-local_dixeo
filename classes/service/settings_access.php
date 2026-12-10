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

use local_dixeo\external\service_factory;

/**
 * Who may open the Dixeo settings of a course, or of a course being created.
 *
 * The Dixeo layer must be on and the API configured; the rest is the course's own capability.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_access {
    /**
     * Whether a user may open and save the Dixeo settings of an existing course.
     *
     * @param \context_course $context The course.
     * @param int|null $userid User id, or null for the current user.
     * @return bool
     */
    public static function can_configure_course(\context_course $context, ?int $userid = null): bool {
        return self::site_ready() && has_capability('moodle/course:update', $context, $userid);
    }

    /**
     * Whether a user may choose the Dixeo settings of a course they are creating in a category.
     *
     * The creator holds no role in the course yet, so the course capability is guessed from the role
     * they will get. Creating a course in the category is required as well.
     *
     * @param \context_coursecat $context The category the course is created in.
     * @param int|null $userid User id, or null for the current user.
     * @return bool
     */
    public static function can_configure_new_course(\context_coursecat $context, ?int $userid = null): bool {
        return self::site_ready()
            && has_capability('moodle/course:create', $context, $userid)
            && guess_if_creator_will_have_course_capability('moodle/course:update', $context, $userid);
    }

    /**
     * Whether a user may read the File Sync status of a course.
     *
     * @param \context_course $context The course.
     * @param int|null $userid User id, or null for the current user.
     * @return bool
     */
    public static function can_read_sync_status(\context_course $context, ?int $userid = null): bool {
        return has_capability('local/dixeo:generate', $context, $userid);
    }

    /**
     * Whether the Dixeo layer is on and the API has a URL and a key.
     *
     * @return bool
     */
    private static function site_ready(): bool {
        $enabled = service_factory::get_settings_config()
            ->get('local_dixeo', 'enabled', \context_system::instance())
            ->get_value();
        return $enabled === '1' && service_factory::get_client()->is_configured();
    }
}
