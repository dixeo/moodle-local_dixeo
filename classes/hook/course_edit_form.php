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

namespace local_dixeo\hook;

use local_dixeo\external\service_factory;

/**
 * Dixeo section on the course edit form.
 *
 * Every course form gets the Dixeo header and the "Enable Dixeo" switch, which starts from the course's
 * value, or from the new-course default on a new course, and is saved with the form. An existing course
 * also gets the button that opens the Dixeo settings modal; it is active while the switch is on, saved
 * or not. Nothing is added when the Dixeo layer is off.
 *
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_edit_form {
    /** @var string Header element that groups Dixeo course fields. */
    public const HEADER = 'local_dixeo_settings';

    /** @var string Button that opens the Dixeo settings modal. */
    public const OPEN_BUTTON = 'local_dixeo_settings_open';

    /** @var string The course's "Enable Dixeo" switch. */
    public const ENABLED = 'local_dixeo_enabled';

    /**
     * Add the Dixeo header and the "Enable Dixeo" switch, and the settings button for an existing course.
     *
     * Nothing is added when the Dixeo layer is off.
     *
     * @param \core_course\hook\after_form_definition $hook Course form definition hook.
     */
    public static function definition(\core_course\hook\after_form_definition $hook): void {
        global $OUTPUT, $PAGE;

        $config = service_factory::get_settings_config();
        if (!$config->enabled_for(\context_system::instance())) {
            return;
        }
        $courseid = (int) ($hook->formwrapper->get_course()->id ?? 0);

        $mform = $hook->mform;
        $mform->addElement('header', self::HEADER, get_string('settings_category', 'local_dixeo'));
        $mform->addElement('advcheckbox', self::ENABLED, get_string('sitesettings_courses_enabled', 'local_dixeo'));
        $mform->setDefault(self::ENABLED, $courseid > 0
            ? $config->get('local_dixeo', 'enabled', \context_course::instance($courseid))->get_value()
            : $config->new_course_default_value('local_dixeo', 'enabled'));
        if ($courseid <= 0) {
            return;
        }

        $logo = \html_writer::img($OUTPUT->image_url('dixeo-white', 'local_dixeo'), '', [
            'class' => 'local-dixeo-settings-logo',
            'alt' => '',
            'aria-hidden' => 'true',
            'width' => 16,
            'height' => 16,
        ]);
        $mform->addElement('button', self::OPEN_BUTTON, $logo . get_string('settings_button', 'local_dixeo'), [
            'data-action' => 'local-dixeo-settings-open',
            'type' => 'button',
            'parentclass' => 'local-dixeo-settings-open',
        ], ['customclassoverride' => 'btn-primary']);
        $mform->disabledIf(self::OPEN_BUTTON, self::ENABLED, 'notchecked');
        $PAGE->requires->js_call_amd('local_dixeo/settings_modal', 'init');
    }

    /**
     * Save the "Enable Dixeo" switch with the course form.
     *
     * A new course already holds the new-course default, copied when it was created; the switch then
     * replaces it. Courses created without this form send no switch and keep their default.
     *
     * @param \core_course\hook\after_form_submission $hook Course form submission hook.
     */
    public static function submission(\core_course\hook\after_form_submission $hook): void {
        $data = $hook->get_data();
        if (!property_exists($data, self::ENABLED) || empty($data->id)) {
            return;
        }
        $config = service_factory::get_settings_config();
        if (!$config->enabled_for(\context_system::instance())) {
            return;
        }
        // The course form itself is the permission check: editing needs moodle/course:update and
        // creating needs moodle/course:create, which the creator may hold without the first one.
        $config->set('local_dixeo', 'enabled', \context_course::instance((int) $data->id),
            empty($data->{self::ENABLED}) ? '0' : '1', false);
    }

    /**
     * Give the settings button the course name, context and id, so the modal opens on that course's Status tab.
     *
     * @param \core_course\hook\after_form_definition_after_data $hook Course form after-data hook.
     */
    public static function definition_after_data(\core_course\hook\after_form_definition_after_data $hook): void {
        $mform = $hook->mform;
        if (!$mform->elementExists(self::OPEN_BUTTON)) {
            return;
        }
        $courseid = $mform->elementExists('id') ? self::course_id($mform->getElementValue('id')) : 0;
        $attributes = [
            'data-course-name' => self::element_text($mform->getElementValue('fullname')),
        ];
        if ($courseid > 0) {
            $coursecontext = \context_course::instance($courseid);
            $attributes['data-contextid'] = (string) $coursecontext->id;
            $attributes['data-courseid'] = (string) $courseid;
            $attributes['data-initial'] = 'status';
            if (has_capability('local/dixeo:syncfiles', $coursecontext)) {
                $attributes['data-canmanagesync'] = '1';
            }
        }
        $mform->getElement(self::OPEN_BUTTON)->updateAttributes($attributes);
    }

    /**
     * Course id from the form element, or zero when it is empty.
     *
     * @param mixed $raw Value from the course id element.
     * @return int
     */
    private static function course_id(mixed $raw): int {
        return (int) self::element_text($raw);
    }

    /**
     * Text stored in a form element.
     *
     * @param mixed $raw Value from a form element.
     * @return string
     */
    private static function element_text(mixed $raw): string {
        if (is_array($raw)) {
            $raw = reset($raw);
        }
        return (string) $raw;
    }
}
