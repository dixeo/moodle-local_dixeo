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

use local_dixeo\service\consent_service;

/**
 * Data generator for local_dixeo.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_dixeo_generator extends component_generator_base {
    /**
     * Set the Terms of Use consent switch for the current test.
     *
     * The override lasts for the current test only: the dependency injection container is
     * reset between tests. Call it before {@see self::create_terms_acceptance()}, which
     * records nothing while the switch is off.
     *
     * @param bool $enabled True to run the consent mechanism, false to turn it off.
     * @return void
     */
    public function set_consent_enabled(bool $enabled): void {
        \core\di::set(\local_dixeo\service\consent_switch::class, new \local_dixeo\service\consent_switch($enabled));
    }

    /**
     * Turn Dixeo on for the site and for the courses created afterwards, and optionally for a course.
     *
     * Dixeo ships Off for the site and for new courses. Call this before creating the courses a
     * test needs, so that each new course copies the On default; pass a course id to turn Dixeo
     * on for a course that already exists. New courses start File Sync only when $filesync is
     * true, so a course created afterwards has no sync row unless the test asks for one. The
     * writes are trusted, so no capability is checked. The caller resets the database after the test.
     *
     * @param int|null $courseid Course whose own switch is also turned on, or null for the site only.
     * @param bool $filesync Whether new courses start File Sync.
     * @return void
     */
    public function enable_dixeo(?int $courseid = null, bool $filesync = false): void {
        $config = \local_dixeo\external\service_factory::get_settings_config();
        $system = \context_system::instance();
        $config->set('local_dixeo', 'enabled', $system, '1', false);
        $config->set('local_dixeo', 'enabled_default', $system, '1', false);
        $config->set('local_dixeo', 'filesync_enabled_default', $system, $filesync ? '1' : '0', false);
        if ($courseid !== null) {
            $config->set('local_dixeo', 'enabled', \context_course::instance($courseid), '1', false);
        }
    }

    /**
     * Record that a user accepted the current Dixeo Terms of Use.
     *
     * @param array $record Must contain userid.
     * @return void
     */
    public function create_terms_acceptance(array $record): void {
        if (empty($record['userid'])) {
            throw new coding_exception('create_terms_acceptance() requires userid');
        }
        (new consent_service())->accept((int) $record['userid']);
    }
}
