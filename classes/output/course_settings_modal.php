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

namespace local_dixeo\output;

use local_dixeo\service\settings_access;
use renderable;
use renderer_base;
use templatable;

/**
 * Body of the course settings modal: the Dixeo switch, then the File Sync and Tutor tabs.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_settings_modal implements renderable, templatable {
    /** @var string Tab shown first when none is asked for. */
    public const DEFAULT_TAB = 'filesync';

    /**
     * Modal for one course.
     *
     * @param \context_course $context Course context.
     * @param string $tab Tab to show first: filesync or tutor.
     */
    public function __construct(
        /** @var \context_course Course context. */
        private \context_course $context,
        /** @var string Tab to show first. */
        private string $tab = self::DEFAULT_TAB
    ) {
    }

    /**
     * Template data for local_dixeo/course_settings.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $cards = new site_settings_cards($this->context);
        $course = get_course($this->context->instanceid);

        $master = $cards->rows([
            ['local_dixeo', 'enabled', 'coursesettings_enabled', 'coursesettings_enabled_desc'],
        ]);

        $filesync = $cards->rows([
            ['local_dixeo', 'filesync_enabled', 'sitesettings_courses_filesync', 'coursesettings_filesync_desc'],
        ]);
        $cansync = has_capability('local/dixeo:syncfiles', $this->context);
        foreach ($filesync as &$row) {
            $row['disabled'] = !$cansync;
        }
        unset($row);

        $tutor = $cards->rows([
            ['block_dixeo_tutor', 'tutor_enabled', 'sitesettings_courses_tutor', 'sitesettings_courses_tutor_desc'],
            ['block_dixeo_tutor', 'enabledmodes', 'sitesettings_courses_modes', 'sitesettings_courses_modes_desc'],
        ]);
        // With the tutor off, the other tutor rows are hidden.
        foreach ($tutor as $index => &$row) {
            if ($index > 0) {
                $row['requires'] = $tutor[0]['field'];
                $row['hidden'] = !$tutor[0]['checked'];
            }
        }
        unset($row);

        $tabs = [];
        if ($filesync) {
            // Sync now starts disabled while File Sync is off; the modal keeps it in step with the switch.
            $tabs[] = ['id' => 'filesync', 'iconfilesync' => true, 'rows' => $filesync, 'filesync' => true,
                'cansync' => $cansync, 'filesyncon' => !empty($filesync[0]['checked']),
                'canreadstatus' => settings_access::can_read_sync_status($this->context),
                'label' => get_string('sitesettings_global_filesync', 'local_dixeo')];
        }
        if ($tutor) {
            $tabs[] = ['id' => 'tutor', 'icontutor' => true, 'rows' => $tutor, 'filesync' => false,
                'cansync' => false, 'label' => get_string('sitesettings_global_tutor', 'local_dixeo')];
        }
        $ids = array_column($tabs, 'id');
        $current = in_array($this->tab, $ids, true) ? $this->tab : ($ids[0] ?? '');
        foreach ($tabs as &$tab) {
            $tab['current'] = $tab['id'] === $current;
        }
        unset($tab);

        return [
            'contextid' => $this->context->id,
            'courseid' => (int) $course->id,
            'coursename' => format_string($course->fullname, true, ['context' => $this->context]),
            'master' => $master[0] ?? null,
            'tabs' => $tabs,
            'hastabs' => (bool) $tabs,
        ];
    }
}
