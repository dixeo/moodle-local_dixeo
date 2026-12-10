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

namespace local_dixeo;

use core_external\external_api;
use local_dixeo\external\save_course_settings;
use local_dixeo\external\service_factory;
use local_dixeo\service\course_dixeo_service;
use local_dixeo\service\course_rights_fixture_trait;
use local_dixeo\service\plugin_installation_service;
use local_dixeo\settings\config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/dixeo/tests/service/course_rights_fixture_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(save_course_settings::class)]
/**
 * The course settings web service: who may save, which keys, and the stale-save check.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\external\save_course_settings
 */
final class save_course_settings_test extends \advanced_testcase {
    use course_rights_fixture_trait;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_dixeo');
        $generator->set_consent_enabled(false);
        $generator->enable_dixeo();
        $this->use_mock_dixeo_client();
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * Keys that are not course settings of the modal.
     *
     * @return array[]
     */
    public static function keys_outside_the_modal_provider(): array {
        return [
            'Dixeo-level default' => ['local_dixeo', 'enabled_default'],
            'unknown key' => ['local_dixeo', 'nosuchkey'],
        ];
    }

    /**
     * A user without moodle/course:update is refused and nothing is stored.
     */
    public function test_user_without_course_update_is_refused(): void {
        [$course, $context] = $this->course_with_defaults_off();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        [$basis, $rows] = $this->snapshot($context);
        $this->setUser($student);

        try {
            save_course_settings::execute((int) $course->id, $basis, $this->switch_on());
            $this->fail('A user without moodle/course:update saved the course settings.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $this->assert_nothing_stored($context, $basis, $rows);
    }

    /**
     * An editor is refused while Dixeo is off on the site.
     */
    public function test_editor_is_refused_while_dixeo_is_off_on_the_site(): void {
        [$course, $context] = $this->course_with_defaults_off();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        service_factory::get_settings_config()->set('local_dixeo', 'enabled', \context_system::instance(), '0', false);
        [$basis, $rows] = $this->snapshot($context);
        $this->setUser($teacher);

        try {
            save_course_settings::execute((int) $course->id, $basis, $this->switch_on());
            $this->fail('An editor saved the course settings while Dixeo is off on the site.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $this->assert_nothing_stored($context, $basis, $rows);
    }

    /**
     * A key that is not a course setting of the modal is refused, even with a valid basis.
     */
    public function test_key_outside_the_modal_is_refused(): void {
        foreach (self::keys_outside_the_modal_provider() as [$component, $name]) {
            $this->check_key_outside_the_modal_is_refused($component, $name);
        }
    }

    /**
     * A save made from a stale view of the settings is refused.
     */
    public function test_stale_basis_is_refused(): void {
        [$course, $context] = $this->course_with_defaults_off();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        [$basis, $rows] = $this->snapshot($context);
        $this->setUser($teacher);

        try {
            save_course_settings::execute((int) $course->id, 'stale0', $this->switch_on());
            $this->fail('A stale save was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('settings_changed', $e->errorcode);
        }

        $this->assert_nothing_stored($context, $basis, $rows);
        $this->assertSame('0', $this->setting_value($context, course_dixeo_service::ENABLED));
    }

    /**
     * An editor's save returns the new basis, the File Sync outcome and the summary.
     */
    public function test_editor_save_returns_the_new_basis_and_the_outcome(): void {
        [$course, $context] = $this->course_with_defaults_off('1');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        [$basis] = $this->snapshot($context);
        $this->setUser($teacher);

        $result = save_course_settings::execute((int) $course->id, $basis, $this->switch_on());
        $result = external_api::clean_returnvalue(save_course_settings::execute_returns(), $result);

        $this->assertSame(course_dixeo_service::FILESYNC_STARTED, $result['filesync']);
        $this->assertSame([], $result['declined']);
        $this->assertNotSame($basis, $result['basis']);
        $this->assertSame((new course_dixeo_service())->basis($context), $result['basis']);
        $this->assertIsString($result['summary']);
        $this->assertNotSame('', $result['summary']);
        $this->assertTrue($this->sync_running((int) $course->id));
    }

    /**
     * Assertions for one key outside the modal.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key.
     */
    private function check_key_outside_the_modal_is_refused(string $component, string $name): void {
        $this->setAdminUser();
        [$course, $context] = $this->course_with_defaults_off();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        [$basis, $rows] = $this->snapshot($context);
        $this->setUser($teacher);

        try {
            save_course_settings::execute((int) $course->id, $basis, [
                ['component' => $component, 'name' => $name, 'value' => '1'],
            ]);
            $this->fail('The key ' . $component . '/' . $name . ' was saved.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString($component . '/' . $name, $e->getMessage());
        }

        $this->assert_nothing_stored($context, $basis, $rows);
    }

    /**
     * A course created with Dixeo Off by default, and with the Tutor Off when it is installed.
     *
     * @param string $filesync File Sync in new courses.
     * @return array{0: \stdClass, 1: \context_course}
     */
    private function course_with_defaults_off(string $filesync = '0'): array {
        $tutor = plugin_installation_service::is_component_installed('block_dixeo_tutor') ? '0' : null;
        $this->set_new_course_defaults('0', $filesync, $tutor);
        $course = $this->getDataGenerator()->create_course();
        return [$course, \context_course::instance($course->id)];
    }

    /**
     * Settings that turn Dixeo On, as the web service takes them.
     *
     * @return array[]
     */
    private function switch_on(): array {
        return [['component' => 'local_dixeo', 'name' => 'enabled', 'value' => '1']];
    }

    /**
     * The course's settings basis and stored row count.
     *
     * @param \context_course $context The course.
     * @return array{0: string, 1: int}
     */
    private function snapshot(\context_course $context): array {
        global $DB;

        return [
            (new course_dixeo_service())->basis($context),
            $DB->count_records(config::TABLE, ['contextid' => $context->id]),
        ];
    }

    /**
     * Assert that the course's stored settings did not change.
     *
     * @param \context_course $context The course.
     * @param string $basis Basis before the call.
     * @param int $rows Stored row count before the call.
     */
    private function assert_nothing_stored(\context_course $context, string $basis, int $rows): void {
        [$after, $count] = $this->snapshot($context);
        $this->assertSame($basis, $after);
        $this->assertSame($rows, $count);
    }
}
