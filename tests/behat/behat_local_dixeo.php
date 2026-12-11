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
 * Behat steps for local_dixeo.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps for local_dixeo.
 */
class behat_local_dixeo extends behat_base {
    /**
     * Run the scenario only when the shipped consent switch has the requested state.
     *
     * A web request made by Behat cannot see a test override of the switch, so a scenario
     * that depends on it is skipped when the code ships with the other state.
     *
     * @Given /^the Dixeo consent switch is (on|off)$/
     * @param string $state "on" or "off".
     * @throws \Moodle\BehatExtension\Exception\SkippedException When the shipped state differs.
     */
    public function the_dixeo_consent_switch_is(string $state): void {
        $enabled = \local_dixeo\service\consent_switch::ENABLED;
        if ($enabled !== ($state === 'on')) {
            throw new \Moodle\BehatExtension\Exception\SkippedException(
                'The Dixeo consent switch is ' . ($enabled ? 'on' : 'off') . ' in this build.'
            );
        }
    }

    /**
     * Turn Dixeo on for the site and for the courses created after this step.
     *
     * Dixeo ships off, so a scenario that opens a Dixeo page or uses a Dixeo block turns it on first.
     * New courses keep File Sync off.
     *
     * @Given /^Dixeo is on$/
     */
    public function dixeo_is_on(): void {
        \testing_util::get_data_generator()->get_plugin_generator('local_dixeo')->enable_dixeo();
    }

    // phpcs:disable moodle.Files.LineLength.TooLong
    /**
     * Store a Dixeo setting for the site, or for one course.
     *
     * The write is trusted: no capability is checked.
     *
     * @Given /^the Dixeo setting "(?P<component>[^"]*)" "(?P<key>[^"]*)" is "(?P<value>[^"]*)"(?: in course "(?P<shortname>[^"]*)")?$/
     * @param string $component Frankenstyle component.
     * @param string $key Catalogue key.
     * @param string $value Stored value.
     * @param string $shortname Course short name, or empty for the site.
     */
    public function the_dixeo_setting_is(string $component, string $key, string $value, string $shortname = ''): void {
        global $DB;

        if ($shortname === '') {
            $context = \context_system::instance();
        } else {
            $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
            $context = \context_course::instance($courseid);
        }
        \local_dixeo\external\service_factory::get_settings_config()->set($component, $key, $context, $value, false);
    }
    // phpcs:enable moodle.Files.LineLength.TooLong
}
