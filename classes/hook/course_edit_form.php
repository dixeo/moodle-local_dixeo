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
use local_dixeo\output\course_settings_modal;
use local_dixeo\service\course_dixeo_service;
use local_dixeo\service\settings_access;

/**
 * Dixeo section on the course edit form.
 *
 * An existing course shows a summary of its Dixeo settings and the button that opens the course
 * settings modal, which saves them itself: the form's Save and Cancel never change a Dixeo setting.
 * A new course shows the "Enable Dixeo" switch and the same button; the modal's values are kept in a
 * hidden field and saved with the form. The section shows only to a user who may configure the course.
 * Every created course, with this form or without it, has its Dixeo settings applied once it exists.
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

    /** @var string The new course's "Enable Dixeo" switch. */
    public const ENABLED = 'local_dixeo_enabled';

    /** @var string Hidden field with the modal's values for a new course, as JSON keyed by 'component/key'. */
    public const VALUES = 'local_dixeo_values';

    /** @var string Summary line of an existing course. */
    public const SUMMARY = 'local_dixeo_summary';

    /**
     * Add the Dixeo section for a user who may configure the course, or the course being created.
     *
     * @param \core_course\hook\after_form_definition $hook Course form definition hook.
     */
    public static function definition(\core_course\hook\after_form_definition $hook): void {
        global $OUTPUT, $PAGE;

        $context = $hook->formwrapper->get_context();
        $isnew = !$context instanceof \context_course;
        if ($isnew && (!$context instanceof \context_coursecat || !settings_access::can_configure_new_course($context))) {
            return;
        }
        if (!$isnew && !settings_access::can_configure_course($context)) {
            return;
        }

        $mform = $hook->mform;
        $mform->addElement('header', self::HEADER, get_string('settings_category', 'local_dixeo'));
        $name = \html_writer::div(get_string('coursesettings_title', 'local_dixeo'), 'local-dixeo-course-name');
        if ($isnew) {
            // The Dixeo switch is in the modal; the form keeps its value and the modal's values until the course is created.
            $items = course_settings_modal::new_course_items();
            $mform->addElement('hidden', self::ENABLED, $items[0]['value']);
            $mform->setType(self::ENABLED, PARAM_INT);
            $mform->addElement('hidden', self::VALUES, '');
            $mform->setType(self::VALUES, PARAM_RAW);
            $summary = \html_writer::span(s(course_settings_modal::new_course_summary($items)), '', [
                'data-region' => 'local_dixeo-newcourse-summary',
                'data-items' => json_encode($items),
            ]);
            $note = \html_writer::div('', 'local-dixeo-savedwithform', [
                'data-region' => 'local_dixeo-savedwithform',
                'aria-live' => 'polite',
            ]);
            $line = \html_writer::div($summary, 'local-dixeo-course-summary');
            $mform->addElement('static', self::SUMMARY, '', $name . $line . $note);
        } else {
            $summary = \html_writer::span(s(course_settings_modal::summary_line($context)), 'local-dixeo-summary', [
                'data-region' => 'local_dixeo-course-summary',
            ]);
            // The modal script writes the "Saved" text from data-text after each save.
            $saved = \html_writer::span('', 'local-dixeo-saved', [
                'data-region' => 'local_dixeo-course-saved',
                'aria-live' => 'polite',
                'data-text' => get_string('coursesettings_saved', 'local_dixeo'),
            ]);
            $line = \html_writer::div($summary . $saved, 'local-dixeo-course-summary');
            $mform->addElement('static', self::SUMMARY, '', $name . $line);
        }

        $logo = \html_writer::img($OUTPUT->image_url('dixeo-white', 'local_dixeo'), '', [
            'class' => 'local-dixeo-settings-logo',
            'alt' => '',
            'aria-hidden' => 'true',
            'width' => 16,
            'height' => 16,
        ]);
        $mform->addElement('button', self::OPEN_BUTTON, $logo . get_string('coursesettings_open', 'local_dixeo'), [
            'data-action' => 'local-dixeo-settings-open',
            'type' => 'button',
            'parentclass' => 'local-dixeo-settings-open',
        ], ['customclassoverride' => 'btn-primary']);
        $PAGE->requires->js_call_amd('local_dixeo/settings_modal', 'init');
    }

    /**
     * Apply the Dixeo settings of a course that has just been created.
     *
     * The creator's switch and modal values are used only when the creator may configure a new course in
     * its category, and only for course settings of the modal with values the catalogue accepts. A course
     * created without this form gets the site defaults. Editing an existing course changes nothing here.
     *
     * @param \core_course\hook\after_form_submission $hook Course form submission hook.
     */
    public static function submission(\core_course\hook\after_form_submission $hook): void {
        global $USER;

        if (!$hook->isnewcourse) {
            return;
        }
        $data = $hook->get_data();
        if (empty($data->id)) {
            return;
        }

        $service = new course_dixeo_service();
        $values = [];
        if (property_exists($data, self::ENABLED)) {
            $category = \context_coursecat::instance((int) ($data->category ?? 0), IGNORE_MISSING);
            if ($category && settings_access::can_configure_new_course($category)) {
                $values = self::new_course_values($data, $service);
            }
        }
        $service->apply_new_course(\context_course::instance((int) $data->id), (int) $USER->id, $values);
    }

    /**
     * The new course's switch and modal values, keyed by 'component/key'.
     *
     * @param \stdClass $data Submitted form data.
     * @param course_dixeo_service $service Course Dixeo service.
     * @return array
     */
    private static function new_course_values(\stdClass $data, course_dixeo_service $service): array {
        $values = [course_dixeo_service::ENABLED => empty($data->{self::ENABLED}) ? '0' : '1'];
        $submitted = json_decode((string) ($data->{self::VALUES} ?? ''), true);
        if (!is_array($submitted)) {
            return $values;
        }
        $definitions = $service->course_definitions();
        foreach ($submitted as $key => $value) {
            if (!is_string($key) || $key === course_dixeo_service::ENABLED || !isset($definitions[$key])) {
                continue;
            }
            if (!is_scalar($value) || !$definitions[$key]->accepts((string) $value)) {
                continue;
            }
            $values[$key] = (string) $value;
        }
        return $values;
    }

    /**
     * Give the settings button what the modal needs: the course, or the category of a new course.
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
        } else {
            $context = $hook->formwrapper->get_context();
            $attributes['data-contextid'] = (string) $context->id;
            $attributes['data-newcourse'] = '1';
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
