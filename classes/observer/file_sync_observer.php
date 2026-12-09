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
 * Event observer for file sync triggers.
 *
 * Listens to course creation, course module events, and the course file sync setting.
 * A new course stores that setting from the Dixeo default for new courses. Module changes
 * queue a sync only when that course already has sync on. Saving the course file sync
 * setting updates the operational flag and does not delete files. The service refuses
 * sync when Dixeo is off for the course.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\observer;

use core\event\course_created;
use core\event\course_module_created;
use core\event\course_module_updated;
use core\event\course_module_deleted;
use local_dixeo\event\setting_updated;
use local_dixeo\external\service_factory;
use local_dixeo\service\consent_service;

/**
 * Observer for file sync related events.
 */
class file_sync_observer {
    /** @var array Module types that contain syncable files or SCORM extracts. */
    private const FILE_MODULE_TYPES = ['resource', 'folder', 'scorm'];

    /**
     * Store the new-course Dixeo switch and File Sync defaults, and start sync when both are on.
     *
     * @param course_created $event The event.
     * @return void
     */
    public static function course_created(course_created $event): void {
        $courseid = (int) $event->courseid;
        if ($courseid <= SITEID) {
            return;
        }

        // The course's own Dixeo switch first: the File Sync default below checks it.
        service_factory::get_settings_config()->apply_new_course_default(
            'local_dixeo',
            'enabled',
            \context_course::instance($courseid)
        );
        service_factory::get_file_sync_service()->enable_new_course($courseid, (int) $event->userid);
    }

    /**
     * Keep the operational file sync flag aligned with the stored course setting.
     *
     * Does not write the setting again. Off does not delete remote files. A restored value
     * reaches this observer only when the restorer holds local/dixeo:syncfiles, or when the
     * write is a system restore. A restored On still starts sync only when Dixeo runs in the
     * course and the restoring user may manage file sync and has accepted the current terms;
     * otherwise the stored value waits for a later change by an authorised user.
     *
     * @param setting_updated $event The event.
     * @return void
     */
    public static function setting_updated(setting_updated $event): void {
        $component = $event->other['component'] ?? '';
        $name = $event->other['name'] ?? '';
        if ($component !== 'local_dixeo' || $name !== 'filesync_enabled') {
            return;
        }
        if ($event->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $courseid = (int) $event->courseid;
        if ($courseid <= SITEID) {
            return;
        }

        $config = service_factory::get_settings_config();
        $value = $config->get('local_dixeo', 'filesync_enabled', $event->get_context())->get_value();
        // A restored On starts sync only where Dixeo runs and the restoring user may manage file sync
        // and has accepted the terms.
        if (
            !empty($event->other['restored'])
            && $value === '1'
            && (
                !$config->enabled_for($event->get_context())
                || !has_capability('local/dixeo:syncfiles', $event->get_context(), (int) $event->userid)
                || !(new consent_service())->terms_current((int) $event->userid)
            )
        ) {
            return;
        }
        service_factory::get_file_sync_service()->apply_course_filesync(
            $courseid,
            (int) $event->userid,
            $value === '1'
        );
    }

    /**
     * Handle course module created event.
     *
     * Queues sync if the module is a resource/folder type in an enabled course.
     *
     * @param course_module_created $event The event.
     * @return void
     */
    public static function course_module_created(course_module_created $event): void {
        self::handle_module_change($event);
    }

    /**
     * Handle course module updated event.
     *
     * Queues sync if the module is a resource/folder type in an enabled course.
     *
     * @param course_module_updated $event The event.
     * @return void
     */
    public static function course_module_updated(course_module_updated $event): void {
        self::handle_module_change($event);
    }

    /**
     * Handle course module deleted event.
     *
     * Queues sync if the module was a resource/folder type in an enabled course.
     *
     * @param course_module_deleted $event The event.
     * @return void
     */
    public static function course_module_deleted(course_module_deleted $event): void {
        self::handle_module_change($event);
    }

    /**
     * Handle a module change event.
     *
     * Common logic for created, updated, and deleted events.
     *
     * @param \core\event\base $event The event.
     * @return void
     */
    private static function handle_module_change(\core\event\base $event): void {
        $data = $event->get_data();
        $other = $data['other'] ?? [];

        // Get module name from event data.
        $modulename = $other['modulename'] ?? '';

        if (!in_array($modulename, self::FILE_MODULE_TYPES, true)) {
            return;
        }

        $courseid = $data['courseid'] ?? 0;
        if ($courseid <= 1) {
            return;
        }

        $service = service_factory::get_file_sync_service();

        if (!$service->is_enabled($courseid)) {
            return;
        }

        // Mark as outdated immediately so the UI reflects the change.
        $service->mark_outdated($courseid);

        // Queue debounced sync.
        $service->queue_sync($courseid);
    }
}
