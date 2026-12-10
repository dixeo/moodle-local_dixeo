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

namespace local_dixeo\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_dixeo\output\course_settings_modal;
use local_dixeo\service\course_dixeo_service;
use local_dixeo\service\settings_access;

/**
 * Save the course settings modal of one course: the Dixeo switch and the settings of its tabs.
 *
 * The save is refused when the stored settings changed since the modal was opened, so one editor
 * never overwrites another's change without seeing it.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_course_settings extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'basis' => new external_value(PARAM_ALPHANUM, 'Fingerprint of the stored settings the modal was opened with'),
            'settings' => new external_multiple_structure(
                new external_single_structure([
                    'component' => new external_value(PARAM_COMPONENT, 'Frankenstyle component'),
                    'name' => new external_value(PARAM_ALPHANUMEXT, 'Catalogue key'),
                    'value' => new external_value(PARAM_RAW, 'Value to store'),
                ])
            ),
        ]);
    }

    /**
     * Save the listed settings, then start or pause what they bring.
     *
     * @param int $courseid Course id.
     * @param string $basis Fingerprint of the stored settings the modal was opened with.
     * @param array $settings Values to store.
     * @return array
     */
    public static function execute(int $courseid, string $basis, array $settings): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'basis' => $basis,
            'settings' => $settings,
        ]);
        $context = \context_course::instance($params['courseid']);
        self::validate_context($context);
        if (!settings_access::can_configure_course($context)) {
            throw new \required_capability_exception($context, 'moodle/course:update', 'nopermissions', '');
        }

        $service = new course_dixeo_service();
        $definitions = $service->course_definitions();
        $values = [];
        foreach ($params['settings'] as $setting) {
            $key = $setting['component'] . '/' . $setting['name'];
            if (!isset($definitions[$key])) {
                throw new \invalid_parameter_exception('Not a Dixeo course setting: ' . $key);
            }
            $values[$key] = (string) $setting['value'];
        }
        if ($service->basis($context) !== $params['basis']) {
            throw new \moodle_exception('settings_changed', 'local_dixeo');
        }

        $transaction = $DB->start_delegated_transaction();
        try {
            $result = $service->save($context, $values, (int) $USER->id);
            $transaction->allow_commit();
        } catch (\coding_exception $e) {
            $transaction->rollback(new \invalid_parameter_exception($e->getMessage()));
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
        service_factory::get_settings_config()->clear_applied_cache($context);

        return [
            'basis' => $service->basis($context),
            'filesync' => $result['filesync'],
            'declined' => $result['declined'],
            'summary' => course_settings_modal::summary_line($context),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'basis' => new external_value(PARAM_ALPHANUM, 'Fingerprint of the stored settings after the save'),
            'filesync' => new external_value(PARAM_ALPHA, 'started, declined or unchanged'),
            'declined' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'Setting turned off, as component/key')
            ),
            'summary' => new external_value(PARAM_TEXT, 'Summary line of the stored settings'),
        ]);
    }
}
