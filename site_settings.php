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
 * The Dixeo site page.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_dixeo\external\service_factory;
use local_dixeo\output\site_settings_cards;
use local_dixeo\output\site_settings_page;

admin_externalpage_setup('local_dixeo');

$pageurl = new moodle_url('/local/dixeo/site_settings.php');
$context = context_system::instance();

if (data_submitted()) {
    require_sesskey();
    require_capability('moodle/site:config', $context);

    // The switch is disabled until the site is connected, so nothing is saved before that.
    $connected = !empty(get_config('local_dixeo', 'api_key')) && !empty(get_config('local_dixeo', 'api_url'));
    $enabled = optional_param('enabled', null, PARAM_BOOL);
    $config = service_factory::get_settings_config();
    if ($connected && $enabled !== null) {
        $config->set('local_dixeo', 'enabled', $context, $enabled ? '1' : '0');
    }

    // The settings cards. Their fields are disabled, so not sent, until connected, and hidden, so not saved,
    // while Dixeo is off.
    $errors = [];
    if ($connected && $enabled) {
        foreach ((new site_settings_cards())->fields() as $field => [$component, $key, $type, $allowed]) {
            if ($type === 'multiselect' || $type === 'modules') {
                // An emptied multiselect sends no value, so a marker says it was on the form.
                if (!optional_param($field . '_sent', 0, PARAM_BOOL)) {
                    continue;
                }
                $chosen = optional_param_array($field, [], PARAM_RAW_TRIMMED);
                $value = implode(',', array_values(array_intersect($allowed, $chosen)));
            } else if ($type === 'bool') {
                $value = optional_param($field, null, PARAM_BOOL);
                if ($value === null) {
                    continue;
                }
                $value = $value ? '1' : '0';
            } else {
                $value = optional_param($field, null, $type === 'number' ? PARAM_INT : PARAM_TEXT);
                if ($value === null || ($allowed !== null && !in_array((string) $value, $allowed, true))) {
                    continue;
                }
                $value = trim((string) $value);
            }
            try {
                $config->set($component, $key, $context, $value);
            } catch (\moodle_exception $e) {
                $errors[] = $e->getMessage();
            }
        }
    }

    if ($errors) {
        redirect($pageurl, implode('<br>', array_map('s', $errors)), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect($pageurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_title(get_string('pluginname', 'local_dixeo'));
$PAGE->set_heading($SITE->fullname);
$PAGE->requires->js_call_amd('local_dixeo/site_settings', 'init');

$page = new site_settings_page($pageurl);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_dixeo/site_settings', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
