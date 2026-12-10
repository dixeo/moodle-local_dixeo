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

use local_dixeo\api\client;
use local_dixeo\external\service_factory;

/**
 * Fixtures for the rules that decide who may turn Dixeo, File Sync and the Dixeo blocks On in a course.
 *
 * A course creator holds no role in the course yet, so their rights are guessed from the role new
 * course creators get ($CFG->creatornewroleid). {@see self::course_creator()} builds a user whose
 * course rights can come only from that guess. Every Dixeo call goes to a mock client that fails the
 * test if a request is sent.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait course_rights_fixture_trait {
    /**
     * Install a configured mock client that refuses every request, as the test client and in File Sync.
     *
     * The caller resets the service factory in tearDown().
     *
     * @return client
     */
    protected function use_mock_dixeo_client(): client {
        $client = $this->createMock(client::class);
        $client->method('is_configured')->willReturn(true);
        $client->method('with_timeouts')->willReturnSelf();
        foreach (['get', 'post', 'put', 'delete', 'post_multipart', 'upload_files'] as $method) {
            $client->expects($this->never())->method($method);
        }
        service_factory::set_test_client($client);
        service_factory::set_test_file_sync_service(new file_sync_service(null, $client));
        return $client;
    }

    /**
     * Store the new-course defaults of Dixeo, File Sync and, optionally, the Tutor, as trusted writes.
     *
     * Call {@see self::skip_without_tutor()} before passing a Tutor default.
     *
     * @param string $enabled Dixeo in new courses, '0' or '1'.
     * @param string $filesync File Sync in new courses, '0' or '1'.
     * @param string|null $tutor Tutor in new courses, '0' or '1', or null to leave it unchanged.
     */
    protected function set_new_course_defaults(string $enabled, string $filesync, ?string $tutor = null): void {
        $config = service_factory::get_settings_config();
        $system = \context_system::instance();
        $config->set('local_dixeo', 'enabled_default', $system, $enabled, false);
        $config->set('local_dixeo', 'filesync_enabled_default', $system, $filesync, false);
        if ($tutor !== null) {
            $config->set('block_dixeo_tutor', 'tutor_enabled_default', $system, $tutor, false);
        }
    }

    /**
     * A user who may create courses in the category and whose course rights come only from the new-course role.
     *
     * The user holds only moodle/course:create, through a role assigned in the category. A second role
     * holding exactly $ownercapabilities becomes the role new course creators get. The user is not
     * enrolled anywhere. Call it once per test.
     *
     * @param \core_course_category|\stdClass $category The category the user may create courses in.
     * @param string[] $ownercapabilities Capabilities of the new-course role.
     * @return \stdClass The user.
     */
    protected function course_creator(\core_course_category|\stdClass $category, array $ownercapabilities): \stdClass {
        $generator = $this->getDataGenerator();
        $system = \context_system::instance();
        $user = $generator->create_user();

        $creatorrole = $generator->create_role(['shortname' => 'dixeotestcreator']);
        assign_capability('moodle/course:create', CAP_ALLOW, $creatorrole, $system->id, true);
        role_assign($creatorrole, $user->id, \context_coursecat::instance($category->id)->id);

        $ownerrole = $generator->create_role(['shortname' => 'dixeotestowner']);
        foreach ($ownercapabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $ownerrole, $system->id, true);
        }
        set_config('creatornewroleid', $ownerrole);

        accesslib_clear_all_caches_for_unit_testing();
        return $user;
    }

    /**
     * Effective value of a setting in the course.
     *
     * @param \context_course $context The course.
     * @param string $key Setting as 'component/key'.
     * @return string
     */
    protected function setting_value(\context_course $context, string $key): string {
        [$component, $name] = explode('/', $key, 2);
        return service_factory::get_settings_config()->get($component, $name, $context)->get_value();
    }

    /**
     * Whether the course has an enabled File Sync row.
     *
     * @param int $courseid Course id.
     * @return bool
     */
    protected function sync_running(int $courseid): bool {
        global $DB;

        return $DB->record_exists('local_dixeo_course_ai', ['courseid' => $courseid, 'enabled' => 1]);
    }

    /**
     * Whether the course page has an instance of the block.
     *
     * @param int $courseid Course id.
     * @param string $blockname Block name without the block_ prefix.
     * @return bool
     */
    protected function has_block(int $courseid, string $blockname): bool {
        global $DB;

        return $DB->record_exists('block_instances', [
            'blockname' => $blockname,
            'parentcontextid' => \context_course::instance($courseid)->id,
        ]);
    }

    /**
     * Skip the test unless block_dixeo_tutor is installed.
     */
    protected function skip_without_tutor(): void {
        if (!plugin_installation_service::is_component_installed('block_dixeo_tutor')) {
            $this->markTestSkipped('block_dixeo_tutor is not installed.');
        }
    }
}
