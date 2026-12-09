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

namespace local_dixeo\observer;

use local_dixeo\event\setting_updated;
use local_dixeo\external\service_factory;
use local_dixeo\service\course_blocks_service;

/**
 * Adds the Dixeo blocks to a course when Dixeo or the tutor is turned on there.
 *
 * Turning Dixeo on adds the module generator and the tutor. Turning the tutor on adds the tutor.
 * Turning either off removes nothing. A restored course keeps the blocks of its backup.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_blocks_observer {
    /**
     * Add the missing blocks when a course switch that needs them turns on.
     *
     * @param setting_updated $event The event.
     * @return void
     */
    public static function setting_updated(setting_updated $event): void {
        $component = $event->other['component'] ?? '';
        $name = $event->other['name'] ?? '';
        $blocks = match ($component . '/' . $name) {
            'local_dixeo/enabled' => course_blocks_service::DIXEO_BLOCKS,
            'block_dixeo_tutor/tutor_enabled' => course_blocks_service::TUTOR_BLOCKS,
            default => [],
        };
        if ($blocks === [] || $event->contextlevel != CONTEXT_COURSE || !empty($event->other['restored'])) {
            return;
        }

        $value = service_factory::get_settings_config()->get($component, $name, $event->get_context())->get_value();
        if ($value !== '1') {
            return;
        }
        (new course_blocks_service())->ensure_blocks((int) $event->courseid, $blocks);
    }
}
